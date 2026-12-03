-- SIBCAP: campos opcionales para recuperación por pregunta.
-- Seleccionar primero la BD del proyecto. Compatible con MariaDB del equipo.
-- No ejecutar base.sql para este cambio: contiene DROP TABLE.
-- Estos comandos no eliminan filas ni cambian contraseñas existentes.
-- Las cuentas anteriores conservan NULL hasta configurar su pregunta.
-- La respuesta debe guardarse con password_hash desde PHP, nunca en texto.
-- Agregar columnas no activa por sí solo las pantallas de recuperación.

ALTER TABLE lector
    ADD COLUMN IF NOT EXISTS Pregunta_Recuperacion VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS Respuesta_Recuperacion_Hash VARCHAR(255) NULL;

ALTER TABLE bibliotecario
    ADD COLUMN IF NOT EXISTS Pregunta_Recuperacion VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS Respuesta_Recuperacion_Hash VARCHAR(255) NULL;
