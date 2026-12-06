<?php /** Modales para confirmar y cancelar (los maneja assets/js/app.js). $permiteConfirmar: bool */ ?>
<?php if (!empty($permiteConfirmar)): ?>
<div class="modal fade" id="modalConfirmar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-check2-circle text-success"></i> Confirmar reserva</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p class="mb-2" data-resumen></p>
      <p class="text-muted small mb-0">Se volverá a comprobar la disponibilidad dentro de una transacción antes de confirmar.</p>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-bs-dismiss="modal">Volver</button>
      <button class="btn btn-verde" data-ok><i class="bi bi-check-lg"></i> Confirmar</button></div>
  </div></div>
</div>
<?php endif; ?>
<div class="modal fade" id="modalCancelar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-x-octagon text-danger"></i> Cancelar reserva</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p class="mb-3" data-resumen></p>
      <label class="form-label fw-semibold">Motivo de cancelación <span class="text-danger">*</span></label>
      <textarea class="form-control" rows="3" maxlength="255" placeholder="Escribe el motivo (obligatorio)"></textarea>
      <div class="invalid-feedback">El motivo es obligatorio (mínimo 5 caracteres).</div>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-bs-dismiss="modal">Volver</button>
      <button class="btn btn-danger" data-ok><i class="bi bi-x-lg"></i> Cancelar reserva</button></div>
  </div></div>
</div>
