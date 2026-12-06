<?php
require_once __DIR__ . '/../includes/permisos.php';
require_once __DIR__ . '/../includes/reservas_service.php';
$usuario = requerir_rol('DOCENTE');
$tituloPagina = 'Buscar laboratorio';
$manana = date('Y-m-d', strtotime('+1 day'));
require __DIR__ . '/../includes/header.php';
?>
<div class="card panel mb-4"><div class="card-body">
  <form id="formBuscar" class="row g-3 align-items-end" novalidate>
    <div class="col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= $manana ?>" required></div>
    <div class="col-6 col-md-2"><label class="form-label">Hora de inicio</label><input type="time" name="hora_inicio" class="form-control" value="10:00" min="<?= HORA_MIN ?>" max="<?= HORA_MAX ?>" required></div>
    <div class="col-6 col-md-2"><label class="form-label">Hora de fin</label><input type="time" name="hora_fin" class="form-control" value="11:00" min="<?= HORA_MIN ?>" max="<?= HORA_MAX ?>" required></div>
    <div class="col-md-2"><label class="form-label">Capacidad necesaria</label><input type="number" name="capacidad" class="form-control" min="1" value="20" required></div>
    <div class="col-md-3"><button class="btn btn-verde w-100"><i class="bi bi-search"></i> Buscar laboratorios</button></div>
  </form>
</div></div>
<div id="resultados" class="row g-3"></div>
<?php
$scriptsExtra = <<<'JSX'
<script>
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c]));
document.getElementById("formBuscar").addEventListener("submit", async ev => {
  ev.preventDefault();
  const p = new URLSearchParams(new FormData(ev.target));
  const cont = document.getElementById("resultados");
  cont.innerHTML = "<div class='col-12 text-muted'>Buscando…</div>";
  const r = await fetch(document.body.dataset.base + "/ajax/buscar_disponibilidad.php?" + p);
  const j = await r.json();
  if (!j.ok) { cont.innerHTML = ""; mostrarToast(j.mensaje, "error"); return; }
  if (!j.laboratorios.length) { cont.innerHTML = "<div class='col-12'><div class='alert alert-warning'>Ningún laboratorio tiene la capacidad solicitada.</div></div>"; return; }
  cont.innerHTML = j.laboratorios.map(l => {
    const q = new URLSearchParams({laboratorio_id:l.id, fecha:j.fecha, hora_inicio:j.inicio, hora_fin:j.fin, asistentes:p.get("capacidad")});
    return `<div class="col-md-6 col-xl-4"><div class="lab-card ${l.disponible ? "" : "ocupado"}">
      <div class="d-flex justify-content-between align-items-start mb-2"><div><span class="h5 mb-0">${esc(l.codigo)}</span><div class="text-muted">${esc(l.nombre)}</div></div>
      <span class="badge ${l.disponible ? "badge-disp" : "badge-ocup"}">${l.disponible ? "Disponible" : "Ocupado"}</span></div>
      <p class="small text-muted mb-2">${esc(l.descripcion || "")}</p>
      <div class="mb-3"><i class="bi bi-people"></i> Capacidad máxima: <strong>${l.capacidad}</strong></div>
      ${l.disponible ? `<a class="btn btn-verde btn-sm" href="solicitar_reserva.php?${q}"><i class="bi bi-calendar-plus"></i> Solicitar</a>`
                     : `<div class="small text-danger">Cruce con una reserva confirmada en ${j.inicio}–${j.fin}.</div>`}
    </div></div>`;
  }).join("");
});
</script>
JSX;
require __DIR__ . '/../includes/footer.php'; ?>
