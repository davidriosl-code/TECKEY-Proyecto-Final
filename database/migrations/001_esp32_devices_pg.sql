-- Migración aditiva para API ESP32 v2 — versión PostgreSQL 14+.
-- Equivalente a 001_esp32_devices.sql (MariaDB). Idempotente.

ALTER TABLE devices
  ADD COLUMN IF NOT EXISTS secret_ciphertext TEXT NULL,
  ADD COLUMN IF NOT EXISTS firmware VARCHAR(40) NULL,
  ADD COLUMN IF NOT EXISTS wifi_rssi SMALLINT NULL,
  ADD COLUMN IF NOT EXISTS tamper_open SMALLINT NULL,
  ADD COLUMN IF NOT EXISTS templates_count INTEGER NULL;

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS huellas_docente (
  id SERIAL PRIMARY KEY,
  dispositivo_id INT NOT NULL REFERENCES devices(id) ON DELETE CASCADE,
  fingerprint_id INT NOT NULL CHECK (fingerprint_id BETWEEN 1 AND 300),
  docente_id INT NOT NULL REFERENCES professors(id) ON DELETE RESTRICT,
  active SMALLINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_device_fingerprint UNIQUE (dispositivo_id, fingerprint_id)
);
CREATE INDEX IF NOT EXISTS idx_fp_teacher ON huellas_docente(docente_id);

CREATE TABLE IF NOT EXISTS device_requests (
  id BIGSERIAL PRIMARY KEY,
  dispositivo_id INT NOT NULL REFERENCES devices(id) ON DELETE CASCADE,
  request_id VARCHAR(64) NOT NULL,
  http_status INT NOT NULL,
  response_body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_device_request UNIQUE (dispositivo_id, request_id)
);
CREATE INDEX IF NOT EXISTS idx_device_requests_created ON device_requests(created_at);

CREATE TABLE IF NOT EXISTS device_commands (
  id BIGSERIAL PRIMARY KEY,
  dispositivo_id INT NOT NULL REFERENCES devices(id) ON DELETE CASCADE,
  command_type VARCHAR(10) NOT NULL CHECK (command_type IN ('ENROLL','DELETE','OPEN')),
  fingerprint_id INT NULL CHECK (fingerprint_id IS NULL OR fingerprint_id BETWEEN 1 AND 300),
  docente_id INT NULL REFERENCES professors(id) ON DELETE SET NULL,
  open_ms INT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'PENDIENTE' CHECK (status IN ('PENDIENTE','ENVIADO','HECHO','FALLIDO')),
  attempts SMALLINT NOT NULL DEFAULT 0,
  result VARCHAR(255) NULL,
  created_by INT NULL REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_device_command_queue ON device_commands(dispositivo_id, status, id);
CREATE INDEX IF NOT EXISTS idx_device_command_timeout ON device_commands(status, updated_at);

CREATE TABLE IF NOT EXISTS access_events (
  id BIGSERIAL PRIMARY KEY,
  dispositivo_id INT NULL REFERENCES devices(id) ON DELETE SET NULL,
  aula_id INT NULL REFERENCES classrooms(id) ON DELETE SET NULL,
  docente_id INT NULL REFERENCES professors(id) ON DELETE SET NULL,
  fingerprint_id INT NULL,
  event_type VARCHAR(32) NOT NULL,
  authorized SMALLINT NULL,
  code VARCHAR(40) NOT NULL,
  origin VARCHAR(12) NOT NULL CHECK (origin IN ('ESP32_REAL','SIMULACION')),
  detail VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_access_events_created ON access_events(created_at);
CREATE INDEX IF NOT EXISTS idx_access_events_device ON access_events(dispositivo_id, created_at);
CREATE INDEX IF NOT EXISTS idx_access_events_teacher ON access_events(docente_id, created_at);
CREATE INDEX IF NOT EXISTS idx_access_events_classroom ON access_events(aula_id, created_at);

CREATE TABLE IF NOT EXISTS auth_attempts (
  id BIGSERIAL PRIMARY KEY,
  scope VARCHAR(12) NOT NULL CHECK (scope IN ('login_ip','reset_ip','reset_email')),
  subject_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_auth_attempts_window ON auth_attempts(scope, subject_hash, created_at);

CREATE TABLE IF NOT EXISTS account_activations (
  id BIGSERIAL PRIMARY KEY,
  user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at TIMESTAMP NOT NULL,
  used_at TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_activation_user ON account_activations(user_id, used_at);

-- Columnas que la web usa en el registro unificado (existían en la base MariaDB local)
ALTER TABLE access_logs
  ADD COLUMN IF NOT EXISTS origin VARCHAR(20) NULL,
  ADD COLUMN IF NOT EXISTS device_id VARCHAR(40) NULL;

-- Fechas sin fracciones de segundo (igual que MySQL): "2026-11-22 12:42:57"
DO $$ DECLARE r record; BEGIN
  FOR r IN SELECT table_name, column_name FROM information_schema.columns
           WHERE table_schema='public' AND data_type='timestamp without time zone' AND datetime_precision<>0 LOOP
    EXECUTE format('ALTER TABLE %I ALTER COLUMN %I TYPE timestamp(0)', r.table_name, r.column_name);
  END LOOP;
END $$;
