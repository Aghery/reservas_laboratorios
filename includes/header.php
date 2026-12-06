<?php
/** Cabecera común: <head>, barra superior y sidebar. Requiere $usuario y $tituloPagina. */
$tituloPagina = $tituloPagina ?? 'Panel';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($tituloPagina) ?> · Reservas de Laboratorios</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body data-base="<?= e(BASE_URL) ?>">
<header class="topbar">
  <button class="btn btn-icon d-lg-none" id="btnSidebar" aria-label="Menú"><i class="bi bi-list fs-4"></i></button>
  <a class="brand" href="<?= url(ruta_inicio($usuario['rol'])) ?>"><i class="bi bi-pc-display-horizontal"></i> Reservas de Laboratorios</a>
  <div class="ms-auto d-flex align-items-center gap-3">
    <div class="text-end d-none d-sm-block lh-sm">
      <div class="fw-semibold"><?= e($usuario['nombres'] . ' ' . $usuario['apellidos']) ?></div>
      <small class="text-muted"><?= $usuario['rol'] === 'COORDINACION' ? 'Coordinación' : 'Docente' ?></small>
    </div>
    <a class="btn btn-outline-danger btn-sm" href="<?= url('auth/logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
  </div>
</header>
<div class="layout">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <main class="content">
    <div class="page-title"><h1><?= e($tituloPagina) ?></h1></div>
