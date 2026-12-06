<?php
/**
 * Configuración general y conexión PDO.
 * Ajusta estas constantes si tu XAMPP usa otro usuario/contraseña/puerto.
 */
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'reservas_laboratorios';
const DB_USER = 'root';
const DB_PASS = '';

// Ruta pública del proyecto bajo htdocs (sin barra final).
const BASE_URL = '/reservas_laboratorios';

// Horario institucional permitido para reservar (también define la agenda).
const HORA_MIN = '07:00';
const HORA_MAX = '22:00';

date_default_timezone_set('America/Lima');

/** Devuelve una única conexión PDO (consultas preparadas reales, excepciones). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
