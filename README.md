# Sistema de biblioteca

Aplicación PHP y MySQL para consultar el catálogo de libros y generar reportes de préstamos e inventario. El esquema de referencia está en `sql/01_schema.sql`; los scripts `02_seed.sql` a `05_procedures.sql` agregan datos de demostración, roles, triggers y procedimientos.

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

Antes de ejecutar `03_users_roles.sql`, reemplaza sus valores `CHANGE_ME_*` por contraseñas seguras. Después importa los scripts restantes:

```sh
mysql -u root -p biblioteca_db < sql/03_users_roles.sql
mysql -u root -p biblioteca_db < sql/04_triggers.sql
mysql -u root -p biblioteca_db < sql/05_procedures.sql
```

Los usuarios de demostración insertados por `02_seed.sql` usan la contraseña `Biblio2026*`; cámbiala antes de usar datos reales.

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

El inicio de sesión de la aplicación utiliza la tabla `usuarios` (`usuario`, `contrasena`, `rol`, `activo`). La contraseña de demostración puede reemplazarse generando un hash:

```sh
php utilities/01_generate_password.php
```

Actualiza el hash resultante en `usuarios.contrasena`; nunca almacenes la contraseña en texto plano.

## Estructura

```text
assets/css/       Estilos
backups/          Destino local para respaldos (no se versionan)
config/           Configuración de conexión
includes/         Autenticación, conexión y componentes compartidos
modules/          Inicio de sesión, catálogo, reportes y respaldos
sql/              Esquema, datos, roles, triggers, procedimientos y respaldos
utilities/        Herramientas administrativas
```

## Respaldos

Crea `config/mysql-backup.cnf` con una cuenta MySQL autorizada para respaldar `biblioteca_db`; restringe sus permisos de lectura al usuario del sistema. El archivo debe tener formato de cliente MySQL:

```ini
[client]
user=usuario_de_respaldo
password=contraseña_segura
host=localhost
port=3306
```

Ejecuta:

```sh
bash sql/06_backup.sh
bash sql/07_restore.sh backups/nombre_del_respaldo.sql.gz
```

La restauración reemplaza los datos de `biblioteca_db` y solicita confirmación explícita. Verifica el archivo y el entorno antes de continuar.

## Seguridad

- Usa contraseñas distintas y seguras para los usuarios MySQL; no guardes contraseñas reales en el repositorio.
- Configura HTTPS y protege los archivos de respaldo con reglas equivalentes a `.htaccess` si no usas Apache.
- Los usuarios de demostración y su contraseña son solo para instalación local.
- Valida permisos, datos y protección CSRF antes de habilitar operaciones de escritura en producción.
