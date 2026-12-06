<?php
/** Vista compartida de la agenda diaria (RF4). Requiere $pdo y $fechaAgenda. */
$labsAgenda = agenda_dia($pdo, $fechaAgenda);
$minI = (int)substr(HORA_MIN, 0, 2);
$maxI = (int)substr(HORA_MAX, 0, 2);
$totalMin = ($maxI - $minI) * 60;
?>
<div class="agenda-leyenda mb-3">
  <span><i class="swatch libre"></i> Disponible</span>
  <span><i class="swatch ocupado"></i> Ocupado (confirmada)</span>
</div>
<div class="card panel">
  <div class="card-body p-0">
    <div class="agenda-scroll">
      <div class="agenda-grid">
        <div class="agenda-row agenda-head">
          <div class="agenda-lab"></div>
          <div class="agenda-track">
            <?php for ($h = $minI; $h < $maxI; $h++): ?>
              <div class="agenda-hour" style="left:<?= (($h - $minI) * 60 / $totalMin) * 100 ?>%;width:<?= 6000 / $totalMin ?>%"><?= sprintf('%02d:00', $h) ?></div>
            <?php endfor; ?>
          </div>
        </div>
        <?php foreach ($labsAgenda as $lab): ?>
          <div class="agenda-row">
            <div class="agenda-lab"><strong><?= e($lab['codigo']) ?></strong><small><?= e($lab['nombre']) ?></small></div>
            <div class="agenda-track libre">
              <?php for ($h = $minI; $h < $maxI; $h++): ?>
                <span class="agenda-line" style="left:<?= (($h - $minI) * 60 / $totalMin) * 100 ?>%"></span>
              <?php endfor; ?>
              <?php foreach ($lab['reservas'] as $r):
                  [$hi, $mi] = array_map('intval', explode(':', $r['hora_inicio']));
                  [$hf, $mf] = array_map('intval', explode(':', $r['hora_fin']));
                  $ini = max(0, ($hi * 60 + $mi) - $minI * 60);
                  $fin = min($totalMin, ($hf * 60 + $mf) - $minI * 60);
                  $left = $ini / $totalMin * 100;
                  $width = max(1, ($fin - $ini) / $totalMin * 100); ?>
                <div class="agenda-bloque" style="left:<?= $left ?>%;width:<?= $width ?>%"
                     title="<?= e($r['grupo']) ?> · <?= hhmm($r['hora_inicio']) ?>–<?= hhmm($r['hora_fin']) ?> · <?= (int)$r['asistentes'] ?> asistentes">
                  <b><?= e($r['grupo']) ?></b>
                  <span><?= hhmm($r['hora_inicio']) ?>–<?= hhmm($r['hora_fin']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<h2 class="h6 mt-4 mb-2 text-uppercase text-muted">Detalle de reservas confirmadas — <?= fecha_es($fechaAgenda) ?></h2>
<div class="card panel"><div class="table-responsive">
  <table class="table table-modern align-middle mb-0">
    <thead><tr><th>Laboratorio</th><th>Horario</th><th>Grupo</th><th>Docente</th><th class="text-end">Asistentes</th></tr></thead>
    <tbody>
    <?php $hay = false; foreach ($labsAgenda as $lab): foreach ($lab['reservas'] as $r): $hay = true; ?>
      <tr>
        <td><strong><?= e($lab['codigo']) ?></strong> <span class="text-muted"><?= e($lab['nombre']) ?></span></td>
        <td><?= hhmm($r['hora_inicio']) ?> – <?= hhmm($r['hora_fin']) ?></td>
        <td><?= e($r['grupo']) ?></td>
        <td><?= e($r['docente']) ?></td>
        <td class="text-end"><?= (int)$r['asistentes'] ?></td>
      </tr>
    <?php endforeach; endforeach; if (!$hay): ?>
      <tr><td colspan="5" class="text-center text-muted py-4">No hay reservas confirmadas para esta fecha: todos los laboratorios están disponibles.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div></div>
