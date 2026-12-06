<?php
require_once __DIR__ . '/includes/auth.php';
$u = usuario_actual();
redirigir($u ? ruta_inicio($u['rol']) : 'auth/login.php');
