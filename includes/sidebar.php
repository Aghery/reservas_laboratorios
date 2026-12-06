<?php
/** Menú lateral según rol. */
$actual = basename(dirname($_SERVER['SCRIPT_NAME'])) . '/' . basename($_SERVER['SCRIPT_NAME']);
$menu = $usuario['rol'] === 'COORDINACION'
  ? [
      ['coordinacion/dashboard.php',   'bi-speedometer2',  'Dashboard'],
      ['coordinacion/reservas.php',    'bi-clipboard-check', 'Reservas'],
      ['coordinacion/agenda.php',      'bi-calendar3',     'Agenda diaria'],
      ['coordinacion/laboratorios.php','bi-pc-display',    'Laboratorios'],
      ['coordinacion/historial.php',   'bi-clock-history', 'Historial de estados'],
    ]
  : [
      ['docente/dashboard.php',          'bi-speedometer2',  'Mi panel'],
      ['docente/buscar_laboratorio.php', 'bi-search',        'Buscar laboratorio'],
      ['docente/solicitar_reserva.php',  'bi-calendar-plus', 'Solicitar reserva'],
      ['docente/mis_reservas.php',       'bi-journal-check', 'Mis reservas'],
      ['docente/agenda.php',             'bi-calendar3',     'Agenda de laboratorios'],
    ];
?>
<aside class="sidebar" id="sidebar">
  <nav>
    <?php foreach ($menu as [$ruta, $icono, $texto]): ?>
      <a class="nav-item-link <?= $actual === $ruta ? 'active' : '' ?>" href="<?= url($ruta) ?>">
        <i class="bi <?= $icono ?>"></i><span><?= $texto ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">IESTP Benjamín Franklin<br>Taller de Programación Web</div>
</aside>
