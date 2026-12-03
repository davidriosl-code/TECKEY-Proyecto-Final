-- Migración aditiva para API ESP32 v2. MariaDB 10.4+.
-- No elimina, trunca ni reescribe las nueve filas existentes de devices.
-- devices.ip_address y devices.last_seen se reutilizan como ultima_ip y
-- ultima_comunicacion respectivamente.

ALTER TABLE devices
  ADD COLUMN IF NOT EXISTS secret_ciphertext VARBINARY(512) NULL,
  ADD COLUMN IF NOT EXISTS firmware VARCHAR(40) NULL,
  ADD COLUMN IF NOT EXISTS wifi_rssi SMALLINT NULL,
  ADD COLUMN IF NOT EXISTS tamper_open TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS templates_count SMALLINT UNSIGNED NULL;

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS huellas_docente (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  dispositivo_id INT NOT NULL,
  fingerprint_id SMALLINT UNSIGNED NOT NULL,
  docente_id INT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_device_fingerprint (dispositivo_id, fingerprint_id),
  KEY idx_fp_teacher (docente_id),
  CONSTRAINT fk_fp_device FOREIGN KEY (dispositivo_id) REFERENCES devices(id) ON DELETE CASCADE,
  CONSTRAINT fk_fp_teacher FOREIGN KEY (docente_id) REFERENCES professors(id) ON DELETE RESTRICT,
  CONSTRAINT chk_fp_range CHECK (fingerprint_id BETWEEN 1 AND 300)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS device_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  dispositivo_id INT NOT NULL,
  request_id VARCHAR(64) NOT NULL,
  http_status SMALLINT UNSIGNED NOT NULL,
  response_body MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_device_request (dispositivo_id, request_id),
  KEY idx_device_requests_created (created_at),
  CONSTRAINT fk_request_device FOREIGN KEY (dispositivo_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS device_commands (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  dispositivo_id INT NOT NULL,
  command_type ENUM('ENROLL','DELETE','OPEN') NOT NULL,
  fingerprint_id SMALLINT UNSIGNED NULL,
  docente_id INT NULL,
  open_ms SMALLINT UNSIGNED NULL,
  status ENUM('PENDIENTE','ENVIADO','HECHO','FALLIDO') NOT NULL DEFAULT 'PENDIENTE',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  result VARCHAR(255) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_device_command_queue (dispositivo_id, status, id),
  KEY idx_device_command_timeout (status, updated_at),
  CONSTRAINT fk_command_device FOREIGN KEY (dispositivo_id) REFERENCES devices(id) ON DELETE CASCADE,
  CONSTRAINT fk_command_teacher FOREIGN KEY (docente_id) REFERENCES professors(id) ON DELETE SET NULL,
  CONSTRAINT fk_command_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_command_fp_range CHECK (fingerprint_id IS NULL OR fingerprint_id BETWEEN 1 AND 300)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS access_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  dispositivo_id INT NULL,
  aula_id INT NULL,
  docente_id INT NULL,
  fingerprint_id SMALLINT UNSIGNED NULL,
  event_type VARCHAR(32) NOT NULL,
  authorized TINYINT(1) NULL,
  code VARCHAR(40) NOT NULL,
  origin ENUM('ESP32_REAL','SIMULACION') NOT NULL,
  detail VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_access_events_created (created_at),
  KEY idx_access_events_device (dispositivo_id, created_at),
  KEY idx_access_events_teacher (docente_id, created_at),
  KEY idx_access_events_classroom (aula_id, created_at),
  CONSTRAINT fk_event_device FOREIGN KEY (dispositivo_id) REFERENCES devices(id) ON DELETE SET NULL,
  CONSTRAINT fk_event_room FOREIGN KEY (aula_id) REFERENCES classrooms(id) ON DELETE SET NULL,
  CONSTRAINT fk_event_teacher FOREIGN KEY (docente_id) REFERENCES professors(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS auth_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  scope ENUM('login_ip','reset_ip','reset_email') NOT NULL,
  subject_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_auth_attempts_window (scope, subject_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS account_activations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_activation_token (token_hash),
  KEY idx_activation_user (user_id, used_at),
  CONSTRAINT fk_activation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
