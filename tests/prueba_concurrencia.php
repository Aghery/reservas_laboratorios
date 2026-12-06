<?php
/**
 * PRUEBA 4: dos confirmaciones simultáneas e incompatibles del mismo laboratorio.
 *   php tests/prueba_concurrencia.php
 * Lanza dos procesos PHP independientes (dos conexiones MySQL) que confirman a la vez
 * 14:00-15:00 y 14:30-15:30 en L-02. Un retardo artificial tras la comprobación amplía
 * la ventana de carrera: sin el bloqueo FOR UPDATE ambas tendrían éxito.
 */
if (PHP_SAPI !== 'cli') { exit('Ejecutar solo por línea de comandos.'); }
require_once __DIR__ . '/../includes/reservas_service.php';

// --- Modo trabajador: php prueba_concurrencia.php worker <reservaId> <timestampInicio> ---
if (($argv[1] ?? '') === 'worker') {
    $id = (int)$argv[2];
    $inicio = (float)$argv[3];
    while (microtime(true) < $inicio) usleep(1000);          // barrera de sincronización
    try {
        $r = confirmar_reserva(db(), $id, ['id' => 1, 'rol' => 'COORDINACION'], 500000);
        echo "reserva #$id: CONFIRMADA\n";
    } catch (ReglaNegocioException $e) {
        echo "reserva #$id: RECHAZADA -> " . $e->getMessage() . "\n";
    }
    exit(0);
}

$pdo = db();
$fecha = date('Y-m-d', strtotime('+2 day'));
$lab = (int)$pdo->query("SELECT id FROM laboratorios WHERE codigo='L-02'")->fetchColumn();
$ids = [];
foreach ([['14:00', '15:00'], ['14:30', '15:30']] as [$i, $f]) {
    [$err, $d] = validar_solicitud($pdo, ['laboratorio_id' => $lab, 'fecha' => $fecha, 'hora_inicio' => $i, 'hora_fin' => $f, 'grupo' => 'CONC', 'asistentes' => 10]);
    if ($err) exit('Datos de prueba inválidos: ' . implode(' ', $err) . "\n");
    $ids[] = crear_solicitud($pdo, 2, $d);
}
echo "Solicitudes creadas: #{$ids[0]} (14:00-15:00) y #{$ids[1]} (14:30-15:30) en L-02 el $fecha\n";

$arranque = microtime(true) + 1.5;
$procs = [];
foreach ($ids as $id) {
    $cmd = [PHP_BINARY, __FILE__, 'worker', (string)$id, (string)$arranque];
    $procs[$id] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$id]);
}
foreach ($procs as $id => $p) {
    echo stream_get_contents($pipes[$id][1]) . stream_get_contents($pipes[$id][2]);
    proc_close($p);
}
$conf = (int)$pdo->query("SELECT COUNT(*) FROM reservas WHERE id IN (" . implode(',', $ids) . ") AND estado='CONFIRMADA'")->fetchColumn();
echo "\nConfirmadas: $conf de 2 -> " . ($conf === 1 ? '[OK] solo una confirmación tuvo éxito' : '[FALLO] regla de cruce violada') . "\n";
$pdo->exec('DELETE FROM reservas WHERE id IN (' . implode(',', $ids) . ')');
echo "(Reservas temporales eliminadas)\n";
