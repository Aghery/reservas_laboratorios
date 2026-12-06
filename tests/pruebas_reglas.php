<?php
/**
 * Pruebas 1-3 del enunciado ejecutadas contra la base real (CLI):
 *   php tests/pruebas_reglas.php
 * Crea solicitudes temporales en L-02 (mañana) y las elimina al terminar.
 */
if (PHP_SAPI !== 'cli') { exit('Ejecutar solo por línea de comandos.'); }
require_once __DIR__ . '/../includes/reservas_service.php';

$pdo = db();
$coord = ['id' => 1, 'rol' => 'COORDINACION'];
$docenteId = 2;
$fecha = date('Y-m-d', strtotime('+1 day'));
$labId = (int)$pdo->query("SELECT id FROM laboratorios WHERE codigo='L-02'")->fetchColumn();
$creadas = [];

function intentar(string $titulo, string $esperado, callable $fn): void
{
    try { $r = $fn(); $obt = 'ACEPTADA'; $det = $r; }
    catch (ReglaNegocioException $e) { $obt = 'RECHAZADA'; $det = $e->getMessage(); }
    printf("%-60s esperado=%-9s obtenido=%-9s %s\n   -> %s\n", $titulo, $esperado, $obt, $obt === $esperado ? '[OK]' : '[FALLO]', is_string($det) ? $det : ($det['mensaje'] ?? ''));
}

function solicitar_y_confirmar(PDO $pdo, array $coord, int $doc, int $lab, string $fecha, string $ini, string $fin, int $asist, array &$creadas): array
{
    [$err, $d] = validar_solicitud($pdo, ['laboratorio_id' => $lab, 'fecha' => $fecha, 'hora_inicio' => $ini, 'hora_fin' => $fin,
                                          'grupo' => 'TEST', 'asistentes' => $asist]);
    if ($err) throw new ReglaNegocioException(implode(' ', $err));      // rechazo en la solicitud (p. ej. capacidad)
    $id = crear_solicitud($pdo, $doc, $d);
    $creadas[] = $id;
    return confirmar_reserva($pdo, $id, $coord);                         // rechazo al confirmar (p. ej. cruce)
}

intentar('PRUEBA 1: 09:30-10:30 en L-02 (cruza 09:00-10:00)', 'RECHAZADA',
    fn() => solicitar_y_confirmar($pdo, $coord, $docenteId, $labId, $fecha, '09:30', '10:30', 10, $creadas));
intentar('PRUEBA 2: 10:00-11:00 en L-02 con 24 asistentes', 'ACEPTADA',
    fn() => solicitar_y_confirmar($pdo, $coord, $docenteId, $labId, $fecha, '10:00', '11:00', 24, $creadas));
intentar('PRUEBA 3: 10:00-11:00 en L-02 con 25 asistentes', 'RECHAZADA',
    fn() => solicitar_y_confirmar($pdo, $coord, $docenteId, $labId, $fecha, '10:00', '11:00', 25, $creadas));

if ($creadas) {
    $in = implode(',', array_map('intval', $creadas));
    $pdo->exec("DELETE FROM reservas WHERE id IN ($in)");
    echo "\n(Reservas temporales eliminadas: $in)\n";
}
