<?php
require_once __DIR__ . '/../includes/auth.php';

if (usuario_actual()) redirigir(ruta_inicio(usuario_actual()['rol']));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $error = 'Solicitud no válida. Recarga la página.';
    } else {
        $usuario = trim((string)($_POST['usuario'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if ($usuario === '' || $password === '') {
            $error = 'Ingresa usuario y contraseña.';
        } elseif (iniciar_sesion($usuario, $password)) {
            redirigir(ruta_inicio(usuario_actual()['rol']));
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
$flash = flash_obtener();
?>
<!DOCTYPE html>
<html lang="es"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión · Reservas de Laboratorios</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head><body>
<div class="login-wrap"><div class="login-card">
  <div class="logo"><i class="bi bi-pc-display-horizontal"></i></div>
  <h1 class="h4 text-center fw-bold" style="color:var(--verde-oscuro)">Reservas de Laboratorios</h1>
  <p class="text-center text-muted mb-4">IESTP Benjamín Franklin</p>
  <?php if ($error): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div><?php endif; ?>
  <?php foreach ($flash as $f): ?><div class="alert alert-<?= $f['tipo'] === 'error' ? 'danger' : 'success' ?> py-2"><?= e($f['mensaje']) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Usuario</label>
      <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
        <input class="form-control" name="usuario" required autofocus value="<?= e($_POST['usuario'] ?? '') ?>"></div></div>
    <div class="mb-4"><label class="form-label">Contraseña</label>
      <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
        <input class="form-control" type="password" name="password" required></div></div>
    <button class="btn btn-verde w-100 py-2"><i class="bi bi-box-arrow-in-right"></i> Ingresar</button>
  </form>
</div></div>
</body></html>
