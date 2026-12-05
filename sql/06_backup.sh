#!/bin/sh
set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
CONFIG_FILE="$ROOT_DIR/config/mysql-backup.cnf"
BACKUP_DIR="$ROOT_DIR/backups"

if [ ! -r "$CONFIG_FILE" ]; then
    printf '%s\n' "No se puede leer $CONFIG_FILE. Crea el archivo local a partir del .example." >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"
OUTPUT="$BACKUP_DIR/biblioteca-$(date +%Y%m%d-%H%M%S).sql.gz"
mysqldump --defaults-extra-file="$CONFIG_FILE" --single-transaction --routines biblioteca | gzip > "$OUTPUT"
printf 'Respaldo creado: %s\n' "$OUTPUT"
