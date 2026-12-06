<?php
/**
 * Sesión, autenticación, CSRF, mensajes flash y utilidades de salida segura.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}

/** Escapa texto para HTML (protección XSS). */
function e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $ruta = ''): string
{
    return BASE_URL . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/* ---------- Flash ---------- */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flash_obtener(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Usuario ---------- */
function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Valida credenciales. Devuelve true y abre la sesión si son correctas. */
function iniciar_sesion(string $usuario, string $password): bool
{
    $st = db()->prepare("SELECT id, nombres, apellidos, usuario, password, rol FROM usuarios WHERE usuario = ? AND estado = 'ACTIVO'");
    $st->execute([$usuario]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password'])) {
        return false;
    }
    session_regenerate_id(true);
    unset($u['password']);
    $_SESSION['usuario'] = $u;
    return true;
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}

function ruta_inicio(string $rol): string
{
    return $rol === 'COORDINACION' ? 'coordinacion/dashboard.php' : 'docente/dashboard.php';
}

/* ---------- Presentación ---------- */
function badge_estado(string $estado): string
{
    $clase = ['PENDIENTE' => 'estado-pendiente', 'CONFIRMADA' => 'estado-confirmada', 'CANCELADA' => 'estado-cancelada'][$estado] ?? 'bg-secondary';
    return '<span class="badge estado ' . $clase . '">' . e($estado) . '</span>';
}

function hhmm(string $t): string
{
    return substr($t, 0, 5);
}

function fecha_es(string $f): string
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d ? $d->format('d/m/Y') : $f;
}
