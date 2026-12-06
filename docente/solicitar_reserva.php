<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('DOCENTE');
$pdo = db();
$errores = [];
$v = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requerir_post_csrf('docente/solicitar_reserva.php');
    [$errores, $datos] = validar_solicitud($pdo, $_POST);
    if (!$errores) {
        try {
            // El docente se toma SIEMPRE de la sesión, nunca del formulario.
            $id = crear_solicitud($pdo, (int)$usuario['id'], $datos);
            flash('success', "Solicitud #$id registrada correctamente. Quedó en estado PENDIENTE.");
            redirigir('docente/mis_reservas.php');
        } catch (Throwable $t) {
            error_log('[solicitar] ' . $t->getMessage());
            $errores[] = 'No se pudo registrar la solicitud. Inténtalo nuevamente.';
        }
    }
}
$labs = laboratorios_activos($pdo);
$tituloPagina = 'Solicitar reserva';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($errores): ?>
  <div class="alert alert-danger"><strong><i class="bi bi-x-octagon"></i> La solicitud fue rechazada:</strong>
    <ul class="mb-0"><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="card panel"><div class="card-body">
<form method="post" class="row g-3" novalidate>
  <?= csrf_field() ?>
  <div class="col-md-6"><label class="form-label">Laboratorio *</label>
    <select name="laboratorio_id" class="form-select" required>
      <option value="">Selecciona…</option>
      <?php foreach ($labs as $l): ?>
        <option value="<?= (int)$l['id'] ?>" <?= (string)($v['laboratorio_id'] ?? '') === (string)$l['id'] ? 'selected' : '' ?>>
          <?= e($l['codigo'] . ' — ' . $l['nombre'] . ' (cap. ' . $l['capacidad'] . ')') ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="col-md-6"><label class="form-label">Fecha *</label><input type="date" name="fecha" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($v['fecha'] ?? '') ?>" required></div>
  <div class="col-6 col-md-3"><label class="form-label">Hora de inicio *</label><input type="time" name="hora_inicio" class="form-control" value="<?= e($v['hora_inicio'] ?? '') ?>" required></div>
  <div class="col-6 col-md-3"><label class="form-label">Hora de finalización *</label><input type="time" name="hora_fin" class="form-control" value="<?= e($v['hora_fin'] ?? '') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Grupo *</label><input name="grupo" class="form-control" maxlength="60" placeholder="Ej. DS-2A" value="<?= e($v['grupo'] ?? '') ?>" required></div>
  <div class="col-md-3"><label class="form-label">Número de asistentes *</label><input type="number" name="asistentes" min="1" class="form-control" value="<?= e($v['asistentes'] ?? '') ?>" required></div>
  <div class="col-12"><label class="form-label">Observaciones (opcional)</label><textarea name="observaciones" rows="3" maxlength="500" class="form-control"><?= e($v['observaciones'] ?? '') ?></textarea></div>
  <div class="col-12 d-flex gap-2">
    <button class="btn btn-verde"><i class="bi bi-send"></i> Enviar solicitud</button>
    <a class="btn btn-light" href="<?= url('docente/buscar_laboratorio.php') ?>">Buscar disponibilidad</a>
  </div>
</form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
