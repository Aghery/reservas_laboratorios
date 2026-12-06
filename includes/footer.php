  </main>
</div>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toasts" style="z-index:2000"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($usaChart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?= $scriptsExtra ?? '' ?>
<script>
<?php foreach (flash_obtener() as $f): ?>
  mostrarToast(<?= json_encode($f['mensaje'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, <?= json_encode($f['tipo']) ?>);
<?php endforeach; ?>
</script>
</body>
</html>
