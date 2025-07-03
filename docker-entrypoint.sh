#!/bin/bash
set -e

DB_HOST=${DB_HOST:-db}
DB_PORT=${DB_PORT:-3306}

echo "Waiting for MariaDB at $DB_HOST:$DB_PORT..."

for i in {1..30}; do
  nc -z "$DB_HOST" "$DB_PORT" && echo "Database is UP " && break
  echo "Try $i: still waiting $DB_HOST:$DB_PORT..."
  sleep 1
done

if ! nc -z "$DB_HOST" "$DB_PORT"; then
  echo "Error: database is still failing after 30 seconds. Giving up."
  exit 1
fi

php migrate.php

exec "$@"
