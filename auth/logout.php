<?php
require_once __DIR__ . '/../includes/auth.php';
cerrar_sesion();
session_start();
flash('ok', 'Sesión cerrada correctamente.');
redirigir('auth/login.php');
