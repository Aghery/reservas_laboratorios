<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('COORDINACION');
$pdo = db();
$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT c.*, CONCAT(u.nombres,' ',u.apellidos) AS autor, l.codigo AS lab, r.grupo, r.fecha, r.hora_inicio, r.hora_fin
        FROM cambios_estado c
        JOIN usuarios u ON u.id = c.usuario_id
        JOIN reservas r ON r.id = c.reserva_id
        JOIN laboratorios l ON l.id = r.laboratorio_id";
$p = [];
if ($q !== '') {
    $sql .= " WHERE r.grupo LIKE :q1 OR l.codigo LIKE :q2 OR c.motivo LIKE :q3 OR CAST(c.reserva_id AS CHAR) = :q4";
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $p = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $q];
}
$st = $pdo->prepare($sql . ' ORDER BY c.fecha_cambio DESC, c.id DESC LIMIT 500');
$st->execute($p);
$filas = $st->fetchAll();
$tituloPagina = 'Historial de cambios de estado';
require __DIR__ . '/../includes/header.php';
?>
<form class="row g-2 mb-3" method="get"><div class="col-md-4"><input name="q" class="form-control" placeholder="Buscar por reserva, grupo, laboratorio o motivo" value="<?= e($q) ?>"></div>
  <div class="col-auto"><button class="btn btn-verde"><i class="bi bi-search"></i> Buscar</button></div></form>
<div class="card panel"><div class="table-responsive"><table class="table table-modern align-middle mb-0">
  <thead><tr><th>Fecha del cambio</th><th>Reserva</th><th>Laboratorio</th><th>Grupo</th><th>Cambio</th><th>Motivo</th><th>Realizado por</th></tr></thead><tbody>
  <?php foreach ($filas as $c): ?>
    <tr><td class="text-nowrap"><?= e($c['fecha_cambio']) ?></td><td>#<?= (int)$c['reserva_id'] ?></td><td><strong><?= e($c['lab']) ?></strong></td><td><?= e($c['grupo']) ?></td>
      <td class="text-nowrap"><?= $c['estado_anterior'] ? badge_estado($c['estado_anterior']) . ' <i class="bi bi-arrow-right"></i> ' : '' ?><?= badge_estado($c['estado_nuevo']) ?></td>
      <td class="small"><?= e($c['motivo']) ?></td><td><?= e($c['autor']) ?></td></tr>
  <?php endforeach; if (!$filas): ?><tr><td colspan="7" class="text-center text-muted py-4">Sin registros.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
