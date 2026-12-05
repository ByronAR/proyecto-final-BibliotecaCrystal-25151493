# Sistema de biblioteca

Plantilla inicial para administrar el catálogo de libros, socios y préstamos con PHP, MySQL y PDO. El repositorio incluye el esquema de base de datos, datos de demostración y scripts de respaldo.

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_mysql` y `mbstring`
- MySQL 8.0 o MariaDB 10.6 o superior
- Apache con `mod_rewrite` (opcional para la configuración de seguridad)

## Instalación

1. Clona el repositorio y configura tu servidor local para que la raíz web apunte a `mi_proyecto_sistema/`.
2. Crea la base de datos e importa los scripts en este orden:

   ```sh
   mysql -u root -p < sql/01_schema.sql
   mysql -u root -p biblioteca < sql/02_seed.sql
   mysql -u root -p biblioteca < sql/03_users_roles.sql
   mysql -u root -p biblioteca < sql/04_triggers.sql
   mysql -u root -p biblioteca < sql/05_procedures.sql
   ```

3. Configura las variables de entorno de PHP para la conexión:

   ```text
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=biblioteca
   DB_USER=tu_usuario
   DB_PASSWORD=tu_clave
   ```

4. Genera un hash para la contraseña de un usuario administrador:

   ```sh
   php utilities/01_generate_password.php
   ```

   Escribe la contraseña cuando el programa la solicite. Copia el hash resultante y úsalo al crear el usuario en la tabla `users`. Nunca guardes contraseñas en texto plano ni subas credenciales al repositorio.

## Estructura

```text
assets/css/       Estilos de la aplicación
backups/          Destino local para respaldos (no se versionan)
config/           Configuración de base de datos
includes/         Autenticación, conexión y componentes compartidos
modules/          Funciones organizadas por módulo
sql/              Esquema, datos de ejemplo y automatización SQL
utilities/        Herramientas administrativas
```

## Módulos previstos

- Autenticación con sesiones y roles.
- Catálogo de libros, categorías y autores.
- Registro de socios.
- Préstamos, devoluciones y consulta de préstamos vencidos.
- Reportes de actividad.

## Respaldos

Crea `config/mysql-backup.cnf` a partir de `config/mysql-backup.cnf.example`, establece permisos de lectura solo para tu usuario y completa las credenciales localmente. El archivo real está ignorado por Git.

```sh
sh sql/06_backup.sh
sh sql/07_restore.sh backups/nombre_del_respaldo.sql.gz
```

La restauración reemplaza los datos de la base `biblioteca`; úsala únicamente con un respaldo verificado y en el entorno correcto.

## Seguridad

- Usa HTTPS y secretos de entorno fuera del control de versiones.
- `backups/` está protegido por `.htaccess` en Apache; configura una regla equivalente si usas otro servidor.
- Las cuentas deben almacenar hashes creados con `password_hash()`.
- Los formularios y operaciones de escritura deben validar permisos, datos y protección CSRF antes de habilitarse en producción.

## Estado

Este repositorio es una base para el proyecto académico; revisa la configuración y completa las pantallas de los módulos antes de desplegarlo.
