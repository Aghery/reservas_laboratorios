<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('COORDINACION');
$pdo = db();
$fechaAgenda = (isset($_GET['fecha']) && fecha_valida($_GET['fecha'])) ? $_GET['fecha'] : date('Y-m-d');
$tituloPagina = 'Agenda diaria de laboratorios';
require __DIR__ . '/../includes/header.php';
?>
<form class="row g-2 mb-3" method="get"><div class="col-auto"><input type="date" name="fecha" class="form-control" value="<?= e($fechaAgenda) ?>"></div>
  <div class="col-auto"><button class="btn btn-verde"><i class="bi bi-calendar-check"></i> Ver agenda</button></div></form>
<?php require __DIR__ . '/../includes/agenda_view.php'; require __DIR__ . '/../includes/footer.php'; ?>
