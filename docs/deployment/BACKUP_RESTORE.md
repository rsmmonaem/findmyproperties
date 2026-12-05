# PostgreSQL Backup & Restore Drill — FindMyProperties.xyz

## Automated Backup
Run `scripts/backup-postgres.sh` via cron daily. Store encrypted `.dump` files in off-site private object storage.

## Restore Drill
```bash
createdb -h 127.0.0.1 -p 54322 -U postgres findmyproperties_restore_test
pg_restore -h 127.0.0.1 -p 54322 -U postgres -d findmyproperties_restore_test --no-owner /path/to/findmyproperties_TIMESTAMP.dump
```
Verify row counts (`users`, `properties`, `leads`, `business_transactions`, `commission_ledger`, `audit_logs`) before dropping the test database.
