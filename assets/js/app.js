/* Utilidades comunes: toasts, peticiones POST con CSRF, filtro de tablas, sidebar. */
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

function mostrarToast(mensaje, tipo = 'success') {
  const cont = document.getElementById('toasts');
  if (!cont) return;
  const clase = { success: 'text-bg-success', error: 'text-bg-danger', info: 'text-bg-primary' }[tipo] || 'text-bg-secondary';
  const icono = { success: 'bi-check-circle-fill', error: 'bi-x-octagon-fill', info: 'bi-info-circle-fill' }[tipo] || 'bi-info-circle-fill';
  const el = document.createElement('div');
  el.className = 'toast align-items-center border-0 ' + clase;
  el.setAttribute('role', 'alert');
  el.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="bi ' + icono + ' me-2"></i><span></span></div>' +
    '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  el.querySelector('span').textContent = mensaje; // textContent: sin XSS
  cont.appendChild(el);
  const t = new bootstrap.Toast(el, { delay: 6000 });
  t.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

async function postJSON(url, datos) {
  const fd = new FormData();
  Object.entries(datos).forEach(([k, v]) => fd.append(k, v));
  fd.append('csrf', CSRF);
  const r = await fetch(url, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': CSRF } });
  let json;
  try { json = await r.json(); } catch (e) { json = { ok: false, mensaje: 'Respuesta inesperada del servidor.' }; }
  return json;
}

document.getElementById('btnSidebar')?.addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('abierto');
});

/* Búsqueda instantánea en tablas: <input data-filtra="#idTabla"> */
document.querySelectorAll('[data-filtra]').forEach(inp => {
  inp.addEventListener('input', () => {
    const q = inp.value.toLowerCase();
    document.querySelectorAll(inp.dataset.filtra + ' tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
});

/* Modales de confirmar / cancelar (reservas) */
(function () {
  const mc = document.getElementById('modalConfirmar');
  const mx = document.getElementById('modalCancelar');
  let idActual = null;
  const base = document.body.dataset.base;

  document.querySelectorAll('[data-accion="confirmar"]').forEach(b => b.addEventListener('click', () => {
    idActual = b.dataset.id;
    mc.querySelector('[data-resumen]').textContent = b.dataset.resumen;
    bootstrap.Modal.getOrCreateInstance(mc).show();
  }));
  document.querySelectorAll('[data-accion="cancelar"]').forEach(b => b.addEventListener('click', () => {
    idActual = b.dataset.id;
    mx.querySelector('[data-resumen]').textContent = b.dataset.resumen;
    const t = mx.querySelector('textarea'); t.value = ''; t.classList.remove('is-invalid');
    bootstrap.Modal.getOrCreateInstance(mx).show();
  }));

  async function ejecutar(accion, extra, modal, boton) {
    boton.disabled = true;
    const r = await postJSON(base + '/ajax/gestionar_reserva.php', { accion, id: idActual, ...extra });
    boton.disabled = false;
    bootstrap.Modal.getOrCreateInstance(modal).hide();
    if (r.ok) {
      mostrarToast(r.mensaje, 'success');
      setTimeout(() => location.reload(), 900);
    } else {
      mostrarToast(r.mensaje, 'error');
    }
  }
  mc?.querySelector('[data-ok]').addEventListener('click', e => ejecutar('confirmar', {}, mc, e.currentTarget));
  mx?.querySelector('[data-ok]').addEventListener('click', e => {
    const t = mx.querySelector('textarea');
    if (t.value.trim().length < 5) { t.classList.add('is-invalid'); return; } // aviso rápido; el servidor revalida
    ejecutar('cancelar', { motivo: t.value.trim() }, mx, e.currentTarget);
  });
})();
