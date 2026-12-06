<?php
/**
 * Lógica de negocio de reservas (validaciones, disponibilidad, confirmación,
 * cancelación y concurrencia). Toda regla vive aquí, en PHP/MySQL.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/** Error de regla de negocio (mensaje apto para mostrar al usuario). */
class ReglaNegocioException extends RuntimeException {}

/** Normaliza "HH:MM" o "HH:MM:SS" a "HH:MM:00"; null si es inválida. */
function normalizar_hora(string $h): ?string
{
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', trim($h), $m)) {
        return $m[1] . ':' . $m[2] . ':00';
    }
    return null;
}

function fecha_valida(string $f): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}

/**
 * Regla [inicio, fin): dos intervalos se cruzan si a.inicio < b.fin Y b.inicio < a.fin.
 * 09:00-10:00 y 10:00-11:00 NO se cruzan.
 */
function intervalos_se_cruzan(string $i1, string $f1, string $i2, string $f2): bool
{
    return $i1 < $f2 && $i2 < $f1;
}

/**
 * Valida los datos de una solicitud (RF2). Devuelve [errores, datos limpios].
 * No exige que el horario esté libre: una solicitud PENDIENTE no bloquea el horario.
 */
function validar_solicitud(PDO $pdo, array $in): array
{
    $err = [];
    $d = [];

    $d['laboratorio_id'] = filter_var($in['laboratorio_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $d['fecha']          = trim((string)($in['fecha'] ?? ''));
    $d['hora_inicio']    = normalizar_hora((string)($in['hora_inicio'] ?? ''));
    $d['hora_fin']       = normalizar_hora((string)($in['hora_fin'] ?? ''));
    $d['grupo']          = trim((string)($in['grupo'] ?? ''));
    $d['asistentes']     = filter_var($in['asistentes'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $d['observaciones']  = trim((string)($in['observaciones'] ?? ''));

    $lab = null;
    if ($d['laboratorio_id'] === false) {
        $err[] = 'Selecciona un laboratorio.';
    } else {
        $st = $pdo->prepare("SELECT * FROM laboratorios WHERE id = ? AND estado = 'ACTIVO'");
        $st->execute([$d['laboratorio_id']]);
        $lab = $st->fetch();
        if (!$lab) {
            $err[] = 'El laboratorio no existe o está inactivo.';
        }
    }

    if (!fecha_valida($d['fecha'])) {
        $err[] = 'La fecha no es válida.';
    } elseif ($d['fecha'] < date('Y-m-d')) {
        $err[] = 'La fecha no puede estar en el pasado.';
    }

    if ($d['hora_inicio'] === null) $err[] = 'La hora de inicio no es válida.';
    if ($d['hora_fin'] === null)    $err[] = 'La hora de finalización no es válida.';
    if ($d['hora_inicio'] && $d['hora_fin']) {
        if ($d['hora_fin'] <= $d['hora_inicio']) {
            $err[] = 'La hora de finalización debe ser posterior a la hora de inicio.';
        }
        if ($d['hora_inicio'] < HORA_MIN . ':00' || $d['hora_fin'] > HORA_MAX . ':00') {
            $err[] = 'El horario debe estar entre ' . HORA_MIN . ' y ' . HORA_MAX . '.';
        }
    }

    if ($d['grupo'] === '' || mb_strlen($d['grupo']) > 60) {
        $err[] = 'Indica el nombre o identificación del grupo (máx. 60 caracteres).';
    }
    if ($d['asistentes'] === false) {
        $err[] = 'El número de asistentes debe ser un entero mayor que cero.';
    } elseif ($lab && $d['asistentes'] > (int)$lab['capacidad']) {
        $err[] = sprintf('Los asistentes (%d) superan la capacidad del laboratorio %s (%d).',
            $d['asistentes'], $lab['codigo'], $lab['capacidad']);
    }
    if (mb_strlen($d['observaciones']) > 500) {
        $err[] = 'Las observaciones no pueden superar 500 caracteres.';
    }
    return [$err, $d];
}

/** Registra una solicitud PENDIENTE asociada al docente y su primer historial. */
function crear_solicitud(PDO $pdo, int $docenteId, array $d): int
{
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("INSERT INTO reservas (docente_id, laboratorio_id, grupo, fecha, hora_inicio, hora_fin, asistentes, observaciones, estado)
                             VALUES (?,?,?,?,?,?,?,?, 'PENDIENTE')");
        $st->execute([$docenteId, $d['laboratorio_id'], $d['grupo'], $d['fecha'], $d['hora_inicio'], $d['hora_fin'],
                      $d['asistentes'], $d['observaciones'] !== '' ? $d['observaciones'] : null]);
        $id = (int)$pdo->lastInsertId();
        registrar_cambio($pdo, $id, $docenteId, null, 'PENDIENTE', 'Solicitud registrada');
        $pdo->commit();
        return $id;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

function registrar_cambio(PDO $pdo, int $reservaId, int $usuarioId, ?string $anterior, string $nuevo, ?string $motivo): void
{
    $st = $pdo->prepare('INSERT INTO cambios_estado (reserva_id, usuario_id, estado_anterior, estado_nuevo, motivo) VALUES (?,?,?,?,?)');
    $st->execute([$reservaId, $usuarioId, $anterior, $nuevo, $motivo]);
}

/**
 * ¿Existe una reserva CONFIRMADA del mismo laboratorio que se cruce con [ini, fin)?
 * Con $bloquear = true usa lectura bloqueante (FOR UPDATE) -> lee lo último confirmado.
 */
function buscar_cruce_confirmado(PDO $pdo, int $labId, string $fecha, string $ini, string $fin, ?int $excluirId = null, bool $bloquear = false): ?array
{
    $sql = "SELECT r.id, r.grupo, r.hora_inicio, r.hora_fin FROM reservas r
            WHERE r.laboratorio_id = :lab AND r.fecha = :f AND r.estado = 'CONFIRMADA'
              AND r.hora_inicio < :fin AND r.hora_fin > :ini
              AND (:ex IS NULL OR r.id <> :ex2)
            LIMIT 1" . ($bloquear ? ' FOR UPDATE' : '');
    $st = $pdo->prepare($sql);
    $st->execute([':lab' => $labId, ':f' => $fecha, ':fin' => $fin, ':ini' => $ini, ':ex' => $excluirId, ':ex2' => $excluirId]);
    $fila = $st->fetch();
    return $fila ?: null;
}

/**
 * RF1: laboratorios activos con capacidad suficiente y su disponibilidad en el intervalo.
 */
function buscar_laboratorios(PDO $pdo, string $fecha, string $ini, string $fin, int $capacidad): array
{
    $st = $pdo->prepare("
        SELECT l.id, l.codigo, l.nombre, l.capacidad, l.descripcion,
               (SELECT COUNT(*) FROM reservas r
                 WHERE r.laboratorio_id = l.id AND r.fecha = :f AND r.estado = 'CONFIRMADA'
                   AND r.hora_inicio < :fin AND r.hora_fin > :ini) AS ocupaciones
        FROM laboratorios l
        WHERE l.estado = 'ACTIVO' AND l.capacidad >= :cap
        ORDER BY ocupaciones ASC, l.codigo ASC");
    $st->execute([':f' => $fecha, ':fin' => $fin, ':ini' => $ini, ':cap' => $capacidad]);
    $filas = $st->fetchAll();
    foreach ($filas as &$f) {
        $f['disponible'] = ((int)$f['ocupaciones'] === 0);
    }
    return $filas;
}

/**
 * RF3 · CONFIRMAR. Seguro ante concurrencia:
 *  1) transacción con aislamiento READ COMMITTED;
 *  2) se bloquea la FILA DEL LABORATORIO (SELECT ... FOR UPDATE), lo que serializa
 *     todas las confirmaciones de ese laboratorio (evita también "fantasmas");
 *  3) se bloquea y relee la reserva; 4) se re-comprueba capacidad y cruces con lectura
 *     bloqueante; 5) se actualiza y se registra el historial; 6) COMMIT libera el bloqueo.
 *
 * @param int $retardoUs Pausa artificial (µs) tras comprobar y antes de actualizar; solo para demostrar la prueba 4.
 */
function confirmar_reserva(PDO $pdo, int $reservaId, array $usuario, int $retardoUs = 0): array
{
    if (($usuario['rol'] ?? '') !== 'COORDINACION') {
        throw new ReglaNegocioException('Solo coordinación puede confirmar reservas.');
    }
    // Lectura previa SIN transacción (solo para conocer el laboratorio).
    $st = $pdo->prepare('SELECT laboratorio_id FROM reservas WHERE id = ?');
    $st->execute([$reservaId]);
    $labId = $st->fetchColumn();
    if ($labId === false) {
        throw new ReglaNegocioException('La reserva no existe.');
    }

    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id, capacidad, codigo, estado FROM laboratorios WHERE id = ? FOR UPDATE');
        $st->execute([$labId]);
        $lab = $st->fetch();

        $st = $pdo->prepare('SELECT * FROM reservas WHERE id = ? FOR UPDATE');
        $st->execute([$reservaId]);
        $r = $st->fetch();

        if (!$r) throw new ReglaNegocioException('La reserva no existe.');
        if ($r['estado'] !== 'PENDIENTE') {
            throw new ReglaNegocioException('Solo se pueden confirmar solicitudes PENDIENTES (estado actual: ' . $r['estado'] . ').');
        }
        if ($lab['estado'] !== 'ACTIVO') {
            throw new ReglaNegocioException('El laboratorio ' . $lab['codigo'] . ' está inactivo.');
        }
        if ((int)$r['asistentes'] > (int)$lab['capacidad']) {
            throw new ReglaNegocioException('Los asistentes superan la capacidad del laboratorio ' . $lab['codigo'] . '.');
        }
        $cruce = buscar_cruce_confirmado($pdo, (int)$labId, $r['fecha'], $r['hora_inicio'], $r['hora_fin'], (int)$r['id'], true);
        if ($cruce) {
            throw new ReglaNegocioException(sprintf(
                'RECHAZADA: el horario %s–%s se cruza con la reserva confirmada #%d (%s–%s, grupo %s) en %s.',
                hhmm($r['hora_inicio']), hhmm($r['hora_fin']), $cruce['id'],
                hhmm($cruce['hora_inicio']), hhmm($cruce['hora_fin']), $cruce['grupo'], $lab['codigo']));
        }
        if ($retardoUs > 0) usleep($retardoUs);

        $up = $pdo->prepare("UPDATE reservas SET estado = 'CONFIRMADA', motivo_cancelacion = NULL WHERE id = ?");
        $up->execute([$reservaId]);
        registrar_cambio($pdo, $reservaId, (int)$usuario['id'], 'PENDIENTE', 'CONFIRMADA', 'Reserva confirmada por coordinación');
        $pdo->commit();
        return ['ok' => true, 'mensaje' => 'Reserva confirmada correctamente.'];
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

/**
 * RF3 · CANCELAR. Coordinación cancela cualquiera; el docente solo sus solicitudes PENDIENTES.
 * El motivo es obligatorio y se guarda en la reserva y en el historial.
 */
function cancelar_reserva(PDO $pdo, int $reservaId, array $usuario, string $motivo): array
{
    $motivo = trim($motivo);
    if ($motivo === '') throw new ReglaNegocioException('Debes escribir el motivo de cancelación.');
    if (mb_strlen($motivo) < 5) throw new ReglaNegocioException('El motivo debe tener al menos 5 caracteres.');
    if (mb_strlen($motivo) > 255) throw new ReglaNegocioException('El motivo no puede superar 255 caracteres.');

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM reservas WHERE id = ? FOR UPDATE');
        $st->execute([$reservaId]);
        $r = $st->fetch();
        if (!$r) throw new ReglaNegocioException('La reserva no existe.');

        $esCoord = $usuario['rol'] === 'COORDINACION';
        if (!$esCoord) {
            if ($usuario['rol'] !== 'DOCENTE' || (int)$r['docente_id'] !== (int)$usuario['id']) {
                throw new ReglaNegocioException('No tienes permiso sobre esta reserva.');
            }
            if ($r['estado'] !== 'PENDIENTE') {
                throw new ReglaNegocioException('Solo puedes cancelar tus solicitudes pendientes; contacta a coordinación.');
            }
        }
        if ($r['estado'] === 'CANCELADA') throw new ReglaNegocioException('La reserva ya está cancelada.');

        $up = $pdo->prepare("UPDATE reservas SET estado = 'CANCELADA', motivo_cancelacion = ? WHERE id = ?");
        $up->execute([$motivo, $reservaId]);
        registrar_cambio($pdo, $reservaId, (int)$usuario['id'], $r['estado'], 'CANCELADA', $motivo);
        $pdo->commit();
        return ['ok' => true, 'mensaje' => 'Reserva cancelada. El motivo quedó registrado.'];
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

/** Lista reservas con filtros. Un docente solo ve las suyas (forzado aquí, en servidor). */
function listar_reservas(PDO $pdo, array $usuario, array $f = [], ?int $limite = null): array
{
    $w = [];
    $p = [];
    if ($usuario['rol'] === 'DOCENTE') {
        $w[] = 'r.docente_id = :doc';
        $p[':doc'] = (int)$usuario['id'];
    }
    if (!empty($f['estado']) && in_array($f['estado'], ['PENDIENTE', 'CONFIRMADA', 'CANCELADA'], true)) {
        $w[] = 'r.estado = :est'; $p[':est'] = $f['estado'];
    }
    if (!empty($f['laboratorio_id']) && ctype_digit((string)$f['laboratorio_id'])) {
        $w[] = 'r.laboratorio_id = :lab'; $p[':lab'] = (int)$f['laboratorio_id'];
    }
    if (!empty($f['fecha']) && fecha_valida((string)$f['fecha'])) {
        $w[] = 'r.fecha = :fec'; $p[':fec'] = $f['fecha'];
    }
    if (!empty($f['q'])) {
        $w[] = "(r.grupo LIKE :q1 OR l.nombre LIKE :q2 OR l.codigo LIKE :q3 OR CONCAT(u.nombres,' ',u.apellidos) LIKE :q4)";
        $like = '%' . addcslashes(trim((string)$f['q']), '%_\\') . '%';
        $p[':q1'] = $p[':q2'] = $p[':q3'] = $p[':q4'] = $like;
    }
    $sql = "SELECT r.*, l.codigo AS lab_codigo, l.nombre AS lab_nombre, l.capacidad AS lab_capacidad,
                   CONCAT(u.nombres, ' ', u.apellidos) AS docente
            FROM reservas r
            JOIN laboratorios l ON l.id = r.laboratorio_id
            JOIN usuarios u ON u.id = r.docente_id"
         . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
         . ' ORDER BY r.fecha_solicitud DESC, r.id DESC'
         . ($limite ? ' LIMIT ' . (int)$limite : '');
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function laboratorios_activos(PDO $pdo): array
{
    return $pdo->query("SELECT id, codigo, nombre, capacidad FROM laboratorios WHERE estado = 'ACTIVO' ORDER BY codigo")->fetchAll();
}

/** RF4: reservas CONFIRMADAS de un día, agrupadas por laboratorio. */
function agenda_dia(PDO $pdo, string $fecha): array
{
    $labs = $pdo->query("SELECT id, codigo, nombre, capacidad FROM laboratorios WHERE estado = 'ACTIVO' ORDER BY codigo")->fetchAll();
    $st = $pdo->prepare("SELECT r.id, r.laboratorio_id, r.grupo, r.hora_inicio, r.hora_fin, r.asistentes,
                                CONCAT(u.nombres,' ',u.apellidos) AS docente
                         FROM reservas r JOIN usuarios u ON u.id = r.docente_id
                         WHERE r.fecha = ? AND r.estado = 'CONFIRMADA' ORDER BY r.hora_inicio");
    $st->execute([$fecha]);
    $por = [];
    foreach ($st->fetchAll() as $r) $por[$r['laboratorio_id']][] = $r;
    foreach ($labs as &$l) $l['reservas'] = $por[$l['id']] ?? [];
    return $labs;
}
