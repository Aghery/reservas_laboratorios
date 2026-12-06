-- =====================================================================
--  Reservas de laboratorios · Caso 02 · IESTP Benjamín Franklin
--  Importable en una instalación limpia de MySQL 8 / MariaDB 10.4+ (XAMPP).
--  Credenciales de prueba (contraseñas guardadas con password_hash / bcrypt):
--    coordinacion / Coord2026!      docente1 / Docente2026!      docente2 / Docente2026!
--  Las fechas de ejemplo son relativas a la fecha de importación (mañana = CURDATE()+1).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS reservas_laboratorios CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reservas_laboratorios;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS cambios_estado;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS laboratorios;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombres        VARCHAR(80)  NOT NULL,
  apellidos      VARCHAR(80)  NOT NULL,
  usuario        VARCHAR(40)  NOT NULL,
  password       VARCHAR(255) NOT NULL,
  rol            ENUM('DOCENTE','COORDINACION') NOT NULL,
  estado         ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laboratorios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo      VARCHAR(20)  NOT NULL,
  nombre      VARCHAR(100) NOT NULL,
  capacidad   SMALLINT UNSIGNED NOT NULL,
  descripcion VARCHAR(255) NULL,
  estado      ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (id),
  UNIQUE KEY uq_laboratorios_codigo (codigo),
  CONSTRAINT ck_lab_capacidad CHECK (capacidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservas (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  docente_id         INT UNSIGNED NOT NULL,
  laboratorio_id     INT UNSIGNED NOT NULL,
  grupo              VARCHAR(60)  NOT NULL,
  fecha              DATE NOT NULL,
  hora_inicio        TIME NOT NULL,
  hora_fin           TIME NOT NULL,
  asistentes         SMALLINT UNSIGNED NOT NULL,
  observaciones      VARCHAR(500) NULL,
  estado             ENUM('PENDIENTE','CONFIRMADA','CANCELADA') NOT NULL DEFAULT 'PENDIENTE',
  motivo_cancelacion VARCHAR(255) NULL,
  fecha_solicitud    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_res_disponibilidad (laboratorio_id, fecha, estado, hora_inicio, hora_fin),
  KEY idx_res_docente (docente_id, estado),
  CONSTRAINT fk_res_docente FOREIGN KEY (docente_id)     REFERENCES usuarios(id)     ON UPDATE CASCADE,
  CONSTRAINT fk_res_lab     FOREIGN KEY (laboratorio_id) REFERENCES laboratorios(id) ON UPDATE CASCADE,
  CONSTRAINT ck_res_horas   CHECK (hora_fin > hora_inicio),
  CONSTRAINT ck_res_asist   CHECK (asistentes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cambios_estado (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reserva_id      INT UNSIGNED NOT NULL,
  usuario_id      INT UNSIGNED NOT NULL,
  estado_anterior ENUM('PENDIENTE','CONFIRMADA','CANCELADA') NULL,
  estado_nuevo    ENUM('PENDIENTE','CONFIRMADA','CANCELADA') NOT NULL,
  motivo          VARCHAR(255) NULL,
  fecha_cambio    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cambios_reserva (reserva_id, fecha_cambio),
  CONSTRAINT fk_cam_reserva FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE,
  CONSTRAINT fk_cam_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------ DATOS DE PRUEBA ------------------------------
INSERT INTO usuarios (id, nombres, apellidos, usuario, password, rol) VALUES
 (1, 'Marta',  'Quispe Salas',   'coordinacion', '$2y$10$8vjeBWVW0WosGsyVuWVjb.5BCwzjZlaglgBT7o3S.r6U3bUF.NjJm', 'COORDINACION'),
 (2, 'Carla',  'Mendoza Ríos',   'docente1',     '$2y$10$YTjCo4Pe10V2MPGICZ5ECeHDgt/HpExEg1VYS717/HAZr6xEDeGYm', 'DOCENTE'),
 (3, 'Luis',   'Paredes Soto',   'docente2',     '$2y$10$YTjCo4Pe10V2MPGICZ5ECeHDgt/HpExEg1VYS717/HAZr6xEDeGYm', 'DOCENTE');

INSERT INTO laboratorios (id, codigo, nombre, capacidad, descripcion, estado) VALUES
 (1, 'L-01', 'Laboratorio de Cómputo 1',     30, 'Equipos de escritorio, proyector y pizarra interactiva', 'ACTIVO'),
 (2, 'L-02', 'Laboratorio de Cómputo 2',     24, 'Laboratorio de desarrollo de software', 'ACTIVO'),
 (3, 'L-03', 'Laboratorio de Redes',         20, 'Switches, routers y cableado estructurado', 'ACTIVO'),
 (4, 'L-04', 'Laboratorio de Electrónica',   18, 'Bancos de trabajo y osciloscopios', 'ACTIVO');

-- Reserva obligatoria del enunciado: L-02, CONFIRMADA, 09:00-10:00 (mañana).
INSERT INTO reservas (id, docente_id, laboratorio_id, grupo, fecha, hora_inicio, hora_fin, asistentes, observaciones, estado, motivo_cancelacion) VALUES
 (1, 2, 2, 'DS-2A', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', '10:00:00', 20, 'Práctica de PHP y MySQL', 'CONFIRMADA', NULL),
 (2, 3, 1, 'DS-3B', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '10:00:00', 28, NULL, 'CONFIRMADA', NULL),
 (3, 2, 3, 'RD-1A', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', '16:00:00', 18, 'Configuración de VLAN', 'PENDIENTE', NULL),
 (4, 3, 2, 'DS-3B', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', '12:00:00', 22, NULL, 'CANCELADA', 'El docente no podrá asistir a la sesión');

INSERT INTO cambios_estado (reserva_id, usuario_id, estado_anterior, estado_nuevo, motivo) VALUES
 (1, 2, NULL, 'PENDIENTE', 'Solicitud registrada'),
 (1, 1, 'PENDIENTE', 'CONFIRMADA', 'Reserva confirmada por coordinación'),
 (2, 3, NULL, 'PENDIENTE', 'Solicitud registrada'),
 (2, 1, 'PENDIENTE', 'CONFIRMADA', 'Reserva confirmada por coordinación'),
 (3, 2, NULL, 'PENDIENTE', 'Solicitud registrada'),
 (4, 3, NULL, 'PENDIENTE', 'Solicitud registrada'),
 (4, 1, 'PENDIENTE', 'CANCELADA', 'El docente no podrá asistir a la sesión');
