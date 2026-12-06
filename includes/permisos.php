<?php
/**
 * Control de acceso por rol. SIEMPRE se valida en servidor (no solo ocultando botones).
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Exige sesión válida y usuario aún activo; si no, redirige al login. */
function requerir_login(): array
{
    $u = usuario_actual();
    if (!$u) {
        redirigir('auth/login.php');
    }
    $st = db()->prepare("SELECT rol FROM usuarios WHERE id = ? AND estado = 'ACTIVO'");
    $st->execute([$u['id']]);
    $fila = $st->fetch();
    if (!$fila) {
        cerrar_sesion();
        session_start();
        flash('error', 'Tu cuenta ya no está activa.');
        redirigir('auth/login.php');
    }
    $_SESSION['usuario']['rol'] = $fila['rol'];
    return $_SESSION['usuario'];
}

/** Exige un rol concreto para páginas HTML. */
function requerir_rol(string $rol): array
{
    $u = requerir_login();
    if ($u['rol'] !== $rol) {
        http_response_code(403);
        flash('error', 'No tienes permiso para acceder a esa sección.');
        redirigir(ruta_inicio($u['rol']));
    }
    return $u;
}

/** Variante para endpoints AJAX: responde JSON 401/403 en lugar de redirigir. */
function requerir_json(?string $rol = null): array
{
    $u = usuario_actual();
    if (!$u) {
        responder_json(['ok' => false, 'mensaje' => 'Sesión expirada. Inicia sesión nuevamente.'], 401);
    }
    $st = db()->prepare("SELECT rol FROM usuarios WHERE id = ? AND estado = 'ACTIVO'");
    $st->execute([$u['id']]);
    $fila = $st->fetch();
    if (!$fila) {
        responder_json(['ok' => false, 'mensaje' => 'Cuenta inactiva.'], 403);
    }
    $u['rol'] = $fila['rol'];
    if ($rol !== null && $u['rol'] !== $rol) {
        responder_json(['ok' => false, 'mensaje' => 'No tienes permiso para esta operación.'], 403);
    }
    return $u;
}

function responder_json(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Exige método POST + token CSRF válido en endpoints AJAX. */
function requerir_post_csrf_json(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        responder_json(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
    }
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_valido($token)) {
        responder_json(['ok' => false, 'mensaje' => 'Token de seguridad inválido. Recarga la página.'], 419);
    }
}

/** Exige POST + CSRF en formularios HTML tradicionales. */
function requerir_post_csrf(string $redireccion): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_valido($_POST['csrf'] ?? null)) {
        flash('error', 'Solicitud no válida (token de seguridad). Inténtalo de nuevo.');
        redirigir($redireccion);
    }
}
