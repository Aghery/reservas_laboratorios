<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('COORDINACION');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requerir_post_csrf('coordinacion/laboratorios.php');
    $accion = (string)($_POST['accion'] ?? '');
    $id     = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $codigo = strtoupper(trim((string)($_POST['codigo'] ?? '')));
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $cap    = filter_var($_POST['capacidad'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
    $desc   = trim((string)($_POST['descripcion'] ?? ''));
    try {
        if (in_array($accion, ['crear', 'editar'], true)) {
            $err = [];
            if (!preg_match('/^[A-Z0-9][A-Z0-9\-]{0,19}$/', $codigo)) $err[] = 'El código es obligatorio (letras, números y guion, máx. 20).';
            if ($nombre === '' || mb_strlen($nombre) > 100) $err[] = 'El nombre es obligatorio (máx. 100 caracteres).';
            if ($cap === false) $err[] = 'La capacidad debe ser un entero entre 1 y 500.';
            if (mb_strlen($desc) > 255) $err[] = 'La descripción no puede superar 255 caracteres.';
            if ($accion === 'editar' && $id === false) $err[] = 'Laboratorio inválido.';
            if ($err) {
                flash('error', implode(' ', $err));
            } elseif ($accion === 'crear') {
                $pdo->prepare("INSERT INTO laboratorios (codigo, nombre, capacidad, descripcion, estado) VALUES (?,?,?,?, 'ACTIVO')")
                    ->execute([$codigo, $nombre, $cap, $desc !== '' ? $desc : null]);
                flash('success', "Laboratorio $codigo creado.");
            } else {
                $pdo->prepare('UPDATE laboratorios SET codigo=?, nombre=?, capacidad=?, descripcion=? WHERE id=?')
                    ->execute([$codigo, $nombre, $cap, $desc !== '' ? $desc : null, $id]);
                flash('success', "Laboratorio $codigo actualizado.");
            }
        } elseif ($accion === 'estado' && $id !== false) {
            $pdo->prepare("UPDATE laboratorios SET estado = IF(estado='ACTIVO','INACTIVO','ACTIVO') WHERE id = ?")->execute([$id]);
            flash('success', 'Estado del laboratorio actualizado.');
        }
    } catch (PDOException $ex) {
        flash('error', $ex->getCode() === '23000' ? 'Ya existe un laboratorio con ese código.' : 'No se pudo guardar el laboratorio.');
    }
    redirigir('coordinacion/laboratorios.php');
}

$labs = $pdo->query("SELECT * FROM laboratorios ORDER BY codigo")->fetchAll();
$tituloPagina = 'Gestión de laboratorios';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <input class="form-control" style="max-width:320px" placeholder="Buscar laboratorio…" data-filtra="#tablaLabs">
  <button class="btn btn-verde" data-bs-toggle="modal" data-bs-target="#modalLab" data-modo="crear"><i class="bi bi-plus-lg"></i> Nuevo laboratorio</button>
</div>
<div class="card panel"><div class="table-responsive"><table id="tablaLabs" class="table table-modern align-middle mb-0">
  <thead><tr><th>Código</th><th>Nombre</th><th>Capacidad</th><th>Descripción</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
  <?php foreach ($labs as $l): ?>
    <tr><td><strong><?= e($l['codigo']) ?></strong></td><td><?= e($l['nombre']) ?></td><td><?= (int)$l['capacidad'] ?></td><td class="small text-muted"><?= e($l['descripcion']) ?></td>
      <td><span class="badge <?= $l['estado'] === 'ACTIVO' ? 'estado-confirmada' : 'estado-cancelada' ?> estado"><?= e($l['estado']) ?></span></td>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalLab" data-modo="editar"
          data-id="<?= (int)$l['id'] ?>" data-codigo="<?= e($l['codigo']) ?>" data-nombre="<?= e($l['nombre']) ?>"
          data-capacidad="<?= (int)$l['capacidad'] ?>" data-descripcion="<?= e($l['descripcion']) ?>"><i class="bi bi-pencil"></i> Editar</button>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button class="btn btn-sm <?= $l['estado'] === 'ACTIVO' ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $l['estado'] === 'ACTIVO' ? 'Desactivar' : 'Activar' ?></button></form>
      </td></tr>
  <?php endforeach; ?>
</tbody></table></div></div>

<div class="modal fade" id="modalLab" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="accion" value="crear"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" id="tituloLab">Nuevo laboratorio</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-5"><label class="form-label">Código *</label><input name="codigo" class="form-control" maxlength="20" required></div>
    <div class="col-7"><label class="form-label">Capacidad *</label><input name="capacidad" type="number" min="1" max="500" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Nombre *</label><input name="nombre" class="form-control" maxlength="100" required></div>
    <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control" rows="2" maxlength="255"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button><button class="btn btn-verde"><i class="bi bi-save"></i> Guardar</button></div>
</form></div></div>
<?php
$scriptsExtra = <<<'JSX'
<script>
document.getElementById('modalLab').addEventListener('show.bs.modal', ev => {
  const b = ev.relatedTarget, f = ev.currentTarget.querySelector('form');
  const editar = b.dataset.modo === 'editar';
  document.getElementById('tituloLab').textContent = editar ? 'Editar laboratorio' : 'Nuevo laboratorio';
  f.accion.value = editar ? 'editar' : 'crear';
  f.id.value = editar ? b.dataset.id : '';
  f.codigo.value = editar ? b.dataset.codigo : '';
  f.nombre.value = editar ? b.dataset.nombre : '';
  f.capacidad.value = editar ? b.dataset.capacidad : '';
  f.descripcion.value = editar ? b.dataset.descripcion : '';
});
</script>
JSX;
require __DIR__ . '/../includes/footer.php'; ?>
