<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('COORDINACION');
$pdo = db();
$tituloPagina = 'Dashboard de coordinación';
$usaChart = true;

$labs = (int)$pdo->query("SELECT COUNT(*) FROM laboratorios WHERE estado='ACTIVO'")->fetchColumn();
$s = $pdo->query("SELECT COUNT(*) total, COALESCE(SUM(estado='PENDIENTE'),0) pend, COALESCE(SUM(estado='CONFIRMADA'),0) conf, COALESCE(SUM(estado='CANCELADA'),0) canc FROM reservas")->fetch();
$recientes = listar_reservas($pdo, $usuario, [], 8);
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl"><div class="stat-card"><div class="icono"><i class="bi bi-pc-display"></i></div><div><div class="num"><?= $labs ?></div><small>Laboratorios</small></div></div></div>
  <div class="col-6 col-xl"><div class="stat-card"><div class="icono"><i class="bi bi-journal-text"></i></div><div><div class="num"><?= (int)$s['total'] ?></div><small>Total de reservas</small></div></div></div>
  <div class="col-6 col-xl"><div class="stat-card azul"><div class="icono"><i class="bi bi-hourglass-split"></i></div><div><div class="num"><?= (int)$s['pend'] ?></div><small>Solicitudes pendientes</small></div></div></div>
  <div class="col-6 col-xl"><div class="stat-card"><div class="icono"><i class="bi bi-check2-circle"></i></div><div><div class="num"><?= (int)$s['conf'] ?></div><small>Confirmadas</small></div></div></div>
  <div class="col-12 col-xl"><div class="stat-card rojo"><div class="icono"><i class="bi bi-x-circle"></i></div><div><div class="num"><?= (int)$s['canc'] ?></div><small>Canceladas</small></div></div></div>
</div>
<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="row g-3">
    <div class="col-sm-6"><a class="quick-link" href="<?= url('coordinacion/reservas.php?estado=PENDIENTE') ?>"><i class="bi bi-clipboard-check"></i><span>Gestionar solicitudes pendientes</span></a></div>
    <div class="col-sm-6"><a class="quick-link" href="<?= url('coordinacion/agenda.php') ?>"><i class="bi bi-calendar3"></i><span>Agenda diaria</span></a></div>
    <div class="col-sm-6"><a class="quick-link" href="<?= url('coordinacion/laboratorios.php') ?>"><i class="bi bi-pc-display"></i><span>Gestionar laboratorios</span></a></div>
    <div class="col-sm-6"><a class="quick-link" href="<?= url('coordinacion/historial.php') ?>"><i class="bi bi-clock-history"></i><span>Historial de estados</span></a></div>
  </div></div>
  <div class="col-lg-4"><div class="card panel h-100"><div class="card-body"><canvas id="grafico" height="170"></canvas></div></div></div>
</div>
<div class="card panel"><div class="card-header">Solicitudes recientes</div>
<div class="table-responsive"><table class="table table-modern align-middle mb-0">
  <thead><tr><th>Docente</th><th>Laboratorio</th><th>Grupo</th><th>Fecha</th><th>Horario</th><th>Estado</th></tr></thead><tbody>
  <?php foreach ($recientes as $r): ?>
    <tr><td><?= e($r['docente']) ?></td><td><strong><?= e($r['lab_codigo']) ?></strong></td><td><?= e($r['grupo']) ?></td><td><?= fecha_es($r['fecha']) ?></td>
    <td><?= hhmm($r['hora_inicio']) ?>–<?= hhmm($r['hora_fin']) ?></td><td><?= badge_estado($r['estado']) ?></td></tr>
  <?php endforeach; if (!$recientes): ?><tr><td colspan="6" class="text-center text-muted py-4">Sin solicitudes.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php
$datos = json_encode([(int)$s['pend'], (int)$s['conf'], (int)$s['canc']]);
$scriptsExtra = "<script>new Chart(document.getElementById('grafico'),{type:'doughnut',data:{labels:['Pendientes','Confirmadas','Canceladas'],datasets:[{data:$datos,backgroundColor:['#1769aa','#146c43','#c62828']}]},options:{plugins:{legend:{position:'bottom'},title:{display:true,text:'Reservas por estado'}}}});</script>";
require __DIR__ . '/../includes/footer.php'; ?>
