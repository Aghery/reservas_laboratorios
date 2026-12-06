<?php
/** RF1 (AJAX): busca laboratorios por fecha, intervalo y capacidad. Cualquier usuario autenticado. */
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';

requerir_json();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    responder_json(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
}
$fecha = trim((string)($_GET['fecha'] ?? ''));
$ini   = normalizar_hora((string)($_GET['hora_inicio'] ?? ''));
$fin   = normalizar_hora((string)($_GET['hora_fin'] ?? ''));
$cap   = filter_var($_GET['capacidad'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$err = [];
if (!fecha_valida($fecha)) $err[] = 'Fecha no válida.';
elseif ($fecha < date('Y-m-d')) $err[] = 'La fecha no puede estar en el pasado.';
if (!$ini || !$fin) $err[] = 'Horas no válidas.';
elseif ($fin <= $ini) $err[] = 'La hora de finalización debe ser posterior a la de inicio.';
elseif ($ini < HORA_MIN . ':00' || $fin > HORA_MAX . ':00') $err[] = 'El horario debe estar entre ' . HORA_MIN . ' y ' . HORA_MAX . '.';
if ($cap === false) $err[] = 'La capacidad debe ser un entero mayor que cero.';
if ($err) responder_json(['ok' => false, 'mensaje' => implode(' ', $err)], 422);

$labs = buscar_laboratorios(db(), $fecha, $ini, $fin, $cap);
foreach ($labs as &$l) {
    $l['capacidad'] = (int)$l['capacidad'];
    unset($l['ocupaciones']);
}
responder_json(['ok' => true, 'laboratorios' => $labs, 'fecha' => $fecha, 'inicio' => hhmm($ini), 'fin' => hhmm($fin)]);
