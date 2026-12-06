<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('COORDINACION');
$pdo = db();
$filtros = ['estado' => $_GET['estado'] ?? '', 'laboratorio_id' => $_GET['laboratorio_id'] ?? '', 'fecha' => $_GET['fecha'] ?? '', 'q' => $_GET['q'] ?? ''];
$reservas = listar_reservas($pdo, $usuario, $filtros);
$labs = laboratorios_activos($pdo);
$tituloPagina = 'Gestión de reservas';
$permiteConfirmar = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="card panel mb-3"><div class="card-body">
<form class="row g-2" method="get">
  <div class="col-md-3"><input name="q" class="form-control" placeholder="Buscar docente, grupo o laboratorio" value="<?= e($filtros['q']) ?>"></div>
  <div class="col-6 col-md-2"><select name="estado" class="form-select"><option value="">Todos los estados</option>
    <?php foreach (['PENDIENTE','CONFIRMADA','CANCELADA'] as $s): ?><option <?= $filtros['estado'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><select name="laboratorio_id" class="form-select"><option value="">Todos los labs</option>
    <?php foreach ($labs as $l): ?><option value="<?= (int)$l['id'] ?>" <?= (string)$filtros['laboratorio_id'] === (string)$l['id'] ? 'selected' : '' ?>><?= e($l['codigo']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input type="date" name="fecha" class="form-control" value="<?= e($filtros['fecha']) ?>"></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-verde flex-fill"><i class="bi bi-funnel"></i> Filtrar</button><a class="btn btn-light" href="reservas.php">Limpiar</a></div>
</form></div></div>
<div class="card panel"><div class="table-responsive"><table class="table table-modern align-middle mb-0">
  <thead><tr><th>#</th><th>Docente</th><th>Laboratorio</th><th>Grupo</th><th>Fecha</th><th>Inicio</th><th>Fin</th><th>Asist.</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($reservas as $r):
      $res = $r['lab_codigo'] . ' · ' . fecha_es($r['fecha']) . ' · ' . hhmm($r['hora_inicio']) . '–' . hhmm($r['hora_fin']) . ' · ' . $r['grupo'] . ' · ' . $r['docente']; ?>
    <tr><td><?= (int)$r['id'] ?></td><td><?= e($r['docente']) ?></td><td><strong><?= e($r['lab_codigo']) ?></strong></td><td><?= e($r['grupo']) ?></td>
      <td><?= fecha_es($r['fecha']) ?></td><td><?= hhmm($r['hora_inicio']) ?></td><td><?= hhmm($r['hora_fin']) ?></td>
      <td><?= (int)$r['asistentes'] ?>/<?= (int)$r['lab_capacidad'] ?></td><td><?= badge_estado($r['estado']) ?>
        <?php if ($r['motivo_cancelacion']): ?><div class="small text-muted"><?= e($r['motivo_cancelacion']) ?></div><?php endif; ?></td>
      <td class="text-end text-nowrap">
        <?php if ($r['estado'] === 'PENDIENTE'): ?>
          <button class="btn btn-sm btn-verde" data-accion="confirmar" data-id="<?= (int)$r['id'] ?>" data-resumen="<?= e($res) ?>"><i class="bi bi-check-lg"></i> Confirmar</button>
        <?php endif; ?>
        <?php if ($r['estado'] !== 'CANCELADA'): ?>
          <button class="btn btn-sm btn-outline-danger" data-accion="cancelar" data-id="<?= (int)$r['id'] ?>" data-resumen="<?= e($res) ?>"><i class="bi bi-x-lg"></i> Cancelar</button>
        <?php endif; ?></td></tr>
  <?php endforeach; if (!$reservas): ?><tr><td colspan="10" class="text-center text-muted py-4">No se encontraron reservas.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require __DIR__ . '/../includes/modales_reserva.php'; require __DIR__ . '/../includes/footer.php'; ?>
