<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('DOCENTE');
$pdo = db();
$tituloPagina = 'Mi panel';

$st = $pdo->prepare("SELECT COUNT(*) total,
    COALESCE(SUM(estado='PENDIENTE'),0) pend, COALESCE(SUM(estado='CONFIRMADA'),0) conf, COALESCE(SUM(estado='CANCELADA'),0) canc
    FROM reservas WHERE docente_id = ?");
$st->execute([$usuario['id']]);
$s = $st->fetch();
$ultimas = listar_reservas($pdo, $usuario, [], 8);
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="icono"><i class="bi bi-journal-text"></i></div><div><div class="num"><?= (int)$s['total'] ?></div><small>Total de reservas</small></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card azul"><div class="icono"><i class="bi bi-hourglass-split"></i></div><div><div class="num"><?= (int)$s['pend'] ?></div><small>Pendientes</small></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="icono"><i class="bi bi-check2-circle"></i></div><div><div class="num"><?= (int)$s['conf'] ?></div><small>Confirmadas</small></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card rojo"><div class="icono"><i class="bi bi-x-circle"></i></div><div><div class="num"><?= (int)$s['canc'] ?></div><small>Canceladas</small></div></div></div>
</div>
<div class="row g-3 mb-4">
  <div class="col-md-4"><a class="quick-link" href="<?= url('docente/buscar_laboratorio.php') ?>"><i class="bi bi-search"></i><span>Buscar laboratorio disponible</span></a></div>
  <div class="col-md-4"><a class="quick-link" href="<?= url('docente/solicitar_reserva.php') ?>"><i class="bi bi-calendar-plus"></i><span>Solicitar una reserva</span></a></div>
  <div class="col-md-4"><a class="quick-link" href="<?= url('docente/agenda.php') ?>"><i class="bi bi-calendar3"></i><span>Ver agenda de laboratorios</span></a></div>
</div>
<div class="card panel"><div class="card-header">Últimas solicitudes</div>
<div class="table-responsive"><table class="table table-modern align-middle mb-0">
  <thead><tr><th>Laboratorio</th><th>Grupo</th><th>Fecha</th><th>Horario</th><th>Asist.</th><th>Estado</th></tr></thead>
  <tbody>
  <?php foreach ($ultimas as $r): ?>
    <tr><td><strong><?= e($r['lab_codigo']) ?></strong></td><td><?= e($r['grupo']) ?></td><td><?= fecha_es($r['fecha']) ?></td>
      <td><?= hhmm($r['hora_inicio']) ?>–<?= hhmm($r['hora_fin']) ?></td><td><?= (int)$r['asistentes'] ?></td><td><?= badge_estado($r['estado']) ?></td></tr>
  <?php endforeach; if (!$ultimas): ?><tr><td colspan="6" class="text-center text-muted py-4">Aún no has realizado solicitudes.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
