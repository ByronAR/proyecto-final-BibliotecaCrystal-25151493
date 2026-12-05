#!/bin/sh
set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
CONFIG_FILE="$ROOT_DIR/config/mysql-backup.cnf"

if [ "$#" -ne 1 ] || [ ! -r "$1" ] || [ ! -r "$CONFIG_FILE" ]; then
    printf 'Uso: %s <respaldo.sql o respaldo.sql.gz>\n' "$0" >&2
    printf 'Verifica también que exista y sea legible %s\n' "$CONFIG_FILE" >&2
    exit 2
fi

case "$1" in
    *.gz) gzip -dc -- "$1" | mysql --defaults-extra-file="$CONFIG_FILE" biblioteca ;;
    *) mysql --defaults-extra-file="$CONFIG_FILE" biblioteca < "$1" ;;
esac

printf '%s\n' 'Restauración completada.'
