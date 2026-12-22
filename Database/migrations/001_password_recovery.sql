-- Migración 001: Recuperación de contraseña con códigos de 6 dígitos (hasheados),
-- control de intentos, expiración, límites de reenvío e invalidación de sesiones.
USE barber_x;

-- Versión de sesión para invalidar sesiones abiertas al cambiar la contraseña.
-- Compatible con MariaDB (XAMPP). En MySQL 8.0+ sin IF NOT EXISTS, omite "IF NOT EXISTS".
ALTER TABLE cliente
  ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 1;

ALTER TABLE cuenta_barbero
  ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 1;

-- Códigos temporales de recuperación (siempre almacenados como hash bcrypt, nunca en texto plano).
CREATE TABLE IF NOT EXISTS recuperacion_codigo (
  id_codigo INT NOT NULL AUTO_INCREMENT,
  email_hash CHAR(64) NOT NULL,
  tipo_usuario ENUM('cliente', 'barbero') NOT NULL,
  id_usuario INT NOT NULL,
  codigo_hash VARCHAR(255) NOT NULL,
  intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expira_en DATETIME NOT NULL,
  usado_en DATETIME DEFAULT NULL,
  anulado_en DATETIME DEFAULT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_codigo),
  KEY rec_codigo_lookup_idx (email_hash, usado_en, anulado_en, expira_en),
  KEY rec_codigo_usuario_idx (tipo_usuario, id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registro de solicitudes/reenvíos por hash de correo (aplica exista o no el usuario).
CREATE TABLE IF NOT EXISTS recuperacion_envio (
  id_envio INT NOT NULL AUTO_INCREMENT,
  email_hash CHAR(64) NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_envio),
  KEY rec_envio_rate_idx (email_hash, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
