# Sistema de biblioteca

Aplicación PHP y MySQL para administrar el catálogo, socios, préstamos, devoluciones y reportes de inventario. El esquema de referencia está en `sql/01_schema.sql`; los scripts `02_seed.sql` a `05_procedures.sql` agregan datos de demostración, roles, triggers y procedimientos.

## Requisitos

- PHP 8.1 o superior con `pdo_mysql`
- MySQL 8.0 o superior
- Bash y las utilidades cliente de MySQL (`mysql`, `mysqldump`, `gzip`) para respaldos

## Instalación de la base de datos

> **Atención:** `01_schema.sql` elimina y vuelve a crear `biblioteca_db`. No lo ejecutes sobre una base que contenga información que quieras conservar.

Ejecuta los scripts en este orden, con una cuenta MySQL que pueda crear bases, usuarios, roles, triggers y rutinas:

```sh
mysql -u root -p < sql/01_schema.sql
mysql -u root -p biblioteca_db < sql/02_seed.sql
```

Antes de ejecutar `03_users_roles.sql`, sustituye los valores de contraseña de sus sentencias `IDENTIFIED BY` por contraseñas seguras y distintas. Configura después las variables `DB_*_PASSWORD` de PHP con las contraseñas correspondientes. El script elimina y vuelve a crear los roles y usuarios de conexión; no lo vuelvas a ejecutar sobre una instalación activa sin planificar ese cambio.

```sh
mysql -u root -p biblioteca_db < sql/03_users_roles.sql
mysql -u root -p biblioteca_db < sql/04_triggers.sql
mysql -u root -p biblioteca_db < sql/05_procedures.sql
```


Los usuarios de demostración insertados por `02_seed.sql` usan la contraseña `Biblio2026*`; cámbiala antes de usar el sistema con datos reales.

## Configuración de PHP

Configura estas variables en el entorno que ejecuta PHP. Las contraseñas deben coincidir con las configuradas para los usuarios de conexión en `03_users_roles.sql`.

```text
DB_HOST=localhost
DB_PORT=3306
DB_NAME=biblioteca_db
DB_LOGIN_PASSWORD=...
DB_ADMIN_PASSWORD=...
DB_OPERADOR_PASSWORD=...
DB_AUDITOR_PASSWORD=...
```

Opcionalmente, se pueden cambiar los nombres de usuario predeterminados con `DB_LOGIN_USER`, `DB_ADMIN_USER`, `DB_OPERADOR_USER` y `DB_AUDITOR_USER`. Los valores predeterminados son `app_login`, `usr_admin`, `usr_operador` y `usr_auditor`.

El inicio de sesión de la aplicación utiliza la tabla `usuarios` (`usuario`, `contrasena`, `rol`, `activo`). Para reemplazar la contraseña de un usuario, configura `DB_ADMIN_PASSWORD` y ejecuta:

```sh
php utilities/01_generate_password.php
```

La herramienta solicita el nombre de usuario y la nueva contraseña, genera el hash con `password_hash()` y lo guarda en `usuarios.contrasena`. La contraseña debe tener al menos 12 caracteres.

## Estructura

```text
assets/css/       Estilos
backups/          Destino local para respaldos (no se versionan)
config/           Configuración de conexión
includes/         Autenticación, conexión y componentes compartidos
modules/          Inicio de sesión, catálogo, préstamos, socios, reportes y respaldos
sql/              Esquema, datos, roles, triggers, procedimientos y respaldos
utilities/        Herramientas administrativas
```

Después de iniciar sesión, el panel principal es `index.php`. Las rutas de los módulos, relativas a la carpeta del proyecto, son `modules/books/index.php` (catálogo), `modules/loans/index.php` (préstamos y devoluciones), `modules/members/index.php` (socios), `modules/reports.php` (reportes) y `modules/backups.php` (respaldos). El sistema ajusta las URL cuando se instala en una subcarpeta. La gestión del catálogo y los respaldos está disponible para administradores; operadores pueden registrar socios y gestionar préstamos; auditores tienen acceso de consulta.

## Respaldos

Configura `config/mysql-backup.cnf` con las credenciales de una cuenta MySQL autorizada para respaldar `biblioteca_db`. La cuenta `backup_user` creada por `03_users_roles.sql` es la prevista para esto. Protege el archivo con permisos del sistema operativo y no lo publiques ni lo agregues al repositorio. Debe tener formato de cliente MySQL:

```ini
[client]
user=usuario_de_respaldo
password=contraseña_segura
host=localhost
port=3306
```

Ejecuta:

```sh
bash sql/06_backup.sh full
bash sql/07_restore.sh backups/nombre_del_respaldo.sql.gz
```

El script admite `full` (predeterminado: estructura, datos, rutinas, triggers y eventos), `schema` (estructura, rutinas, triggers y eventos) y `data` (datos). Los archivos comprimidos `.sql.gz` quedan en `backups/`; el script comprueba el archivo y elimina respaldos de más de 30 días. Guarda además una copia fuera de este equipo.

La restauración reemplaza el contenido actual de `biblioteca_db`, solicita escribir `RESTAURAR` y crea primero un respaldo del estado actual. Verifica el archivo y el entorno antes de continuar.

## Seguridad

- Usa contraseñas distintas y seguras para los usuarios MySQL; no guardes contraseñas reales en el repositorio.
- Configura HTTPS y protege los archivos de respaldo con reglas equivalentes a `.htaccess` si no usas Apache.
- Los usuarios de demostración y su contraseña son solo para instalación local.
- Valida permisos, datos y protección CSRF antes de habilitar operaciones de escritura en producción.
