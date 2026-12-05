-- ============================================================================
-- ARCHIVO: 03_users_roles.sql
-- DESCRIPCIÓN: Creación de roles, usuarios de conexión y privilegios
-- ============================================================================

USE biblioteca_db;

-- Limpieza previa si se re-ejecuta el script
DROP ROLE IF EXISTS 'rol_administrador', 'rol_operador', 'rol_auditor';
DROP USER IF EXISTS 'app_login'@'localhost', 'trigger_runner'@'localhost',
                    'usr_admin'@'localhost', 'usr_operador'@'localhost', 'usr_auditor'@'localhost';

-- 1. Creación de Roles
CREATE ROLE 'rol_administrador', 'rol_operador', 'rol_auditor';

-- 2. Asignación de privilegios a Roles
-- Administrador: control total sobre la BD y ejecución de procedimientos
GRANT ALL PRIVILEGES ON biblioteca_web.* TO 'rol_administrador';

-- Operador: consulta catálogos, registra préstamos/devoluciones y ejecuta reportes
GRANT SELECT ON biblioteca_web.* TO 'rol_operador';
GRANT INSERT, UPDATE ON biblioteca_web.socios TO 'rol_operador';
GRANT INSERT, UPDATE ON biblioteca_web.prestamos TO 'rol_operador';
GRANT INSERT, UPDATE ON biblioteca_web.detalle_prestamo TO 'rol_operador';
GRANT EXECUTE ON biblioteca_web.* TO 'rol_operador';

-- Auditor: solo lectura en tablas y ejecución de procedimientos de reporte
GRANT SELECT ON biblioteca_web.* TO 'rol_auditor';
GRANT EXECUTE ON biblioteca_web.* TO 'rol_auditor';

-- 3. Usuarios de sistema solicitados en la arquitectura
-- app_login: solo puede consultar la tabla usuarios para validar el inicio de sesión
CREATE USER 'app_login'@'localhost' IDENTIFIED BY 'LoginApp2026*';
GRANT SELECT (id_usuario, usuario, contrasena, rol, activo) ON biblioteca_web.usuarios TO 'app_login'@'localhost';

-- trigger_runner: usuario DEFINER con permisos específicos para ejecutar triggers
CREATE USER 'trigger_runner'@'localhost' IDENTIFIED BY 'TriggerRun2026*';
GRANT SELECT, UPDATE (stock_disponible) ON biblioteca_web.libros TO 'trigger_runner'@'localhost';
GRANT INSERT ON biblioteca_web.auditoria_sistema TO 'trigger_runner'@'localhost';

-- 4. Usuarios de conexión asociados a cada rol (para conectarSegunRol() en PHP)
CREATE USER 'usr_admin'@'localhost' IDENTIFIED BY 'AdminWeb2026*';
GRANT 'rol_administrador' TO 'usr_admin'@'localhost';
SET DEFAULT ROLE 'rol_administrador' TO 'usr_admin'@'localhost';

CREATE USER 'usr_operador'@'localhost' IDENTIFIED BY 'OperadorWeb2026*';
GRANT 'rol_operador' TO 'usr_operador'@'localhost';
SET DEFAULT ROLE 'rol_operador' TO 'usr_operador'@'localhost';

CREATE USER 'usr_auditor'@'localhost' IDENTIFIED BY 'AuditorWeb2026*';
GRANT 'rol_auditor' TO 'usr_auditor'@'localhost';
SET DEFAULT ROLE 'rol_auditor' TO 'usr_auditor'@'localhost';

FLUSH PRIVILEGES;