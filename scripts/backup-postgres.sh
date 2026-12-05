#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/var/backups/findmyproperties}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

pg_dump --format=custom --no-owner --no-acl \
  -h "${PGHOST:-127.0.0.1}" -p "${PGPORT:-54322}" -U "${PGUSER:-postgres}" \
  -d "${PGDATABASE:-findmyproperties}" \
  -f "$BACKUP_DIR/findmyproperties_${TIMESTAMP}.dump"

echo "Backup created: $BACKUP_DIR/findmyproperties_${TIMESTAMP}.dump"
