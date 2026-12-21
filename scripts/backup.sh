#!/usr/bin/env bash
set -euo pipefail

# Завантажуємо змінні з .env
if [ -f .env ]; then
  export $(grep -v '^#' .env | xargs)
fi

DB_NAME="${DB_NAME:-autoparts_db}"
BACKUP_DIR="./backups"
TIMESTAMP="$(date +%Y-%m-%d_%H%M%S)"
FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

# Узгоджений логічний дамп InnoDB без блокування таблиць
docker compose exec -T db sh -c \
  'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --events "$MYSQL_DATABASE"' \
  | gzip > "$FILE"

# Перевірка цілісності архіву
if gzip -t "$FILE"; then
  echo "OK: створено та перевірено $FILE"
else
  echo "ERROR: архів пошкоджено!" >&2
  exit 1
fi

# Ротація: видалити копії, старші за 7 днів
find "$BACKUP_DIR" -name "${DB_NAME}_*.sql.gz" -type f -mtime +7 -print -delete