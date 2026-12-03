-- Ejecutar como administrador de PostgreSQL.
-- Crear roles sin contraseñas incrustadas ni cuentas personales.
DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname='teckey_admin') THEN
    CREATE ROLE teckey_admin NOLOGIN;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname='teckey_app') THEN
    CREATE ROLE teckey_app LOGIN;
  END IF;
END $$;
GRANT teckey_admin TO teckey_app;
-- Configurar la contraseña de teckey_app de forma interactiva en psql
-- con \password teckey_app y guardarla en el archivo privado env.vps.
-- Revisar privilegios antes de usar esta configuración en producción.
