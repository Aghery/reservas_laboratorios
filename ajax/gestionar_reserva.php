<?php
/**
 * RF3 (AJAX): confirmar o cancelar una reserva.
 * Los permisos se validan aquí y también dentro del servicio (defensa en profundidad).
 */
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';

$usuario = requerir_json();
requerir_post_csrf_json();

$accion = (string)($_POST['accion'] ?? '');
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) responder_json(['ok' => false, 'mensaje' => 'Identificador de reserva inválido.'], 422);

try {
    $pdo = db();
    switch ($accion) {
        case 'confirmar':
            if ($usuario['rol'] !== 'COORDINACION') {
                responder_json(['ok' => false, 'mensaje' => 'Solo coordinación puede confirmar reservas.'], 403);
            }
            $res = confirmar_reserva($pdo, $id, $usuario);
            break;
        case 'cancelar':
            $res = cancelar_reserva($pdo, $id, $usuario, (string)($_POST['motivo'] ?? ''));
            break;
        default:
            responder_json(['ok' => false, 'mensaje' => 'Acción no reconocida.'], 400);
    }
    responder_json($res);
} catch (ReglaNegocioException $e) {
    responder_json(['ok' => false, 'mensaje' => $e->getMessage()], 409);
} catch (Throwable $e) {
    error_log('[gestionar_reserva] ' . $e->getMessage());
    responder_json(['ok' => false, 'mensaje' => 'Error interno del servidor.'], 500);
}
