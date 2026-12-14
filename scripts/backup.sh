#!/usr/bin/env bash
# Cadangan harian basis data + berkas unggahan, simpan 30 hari (NFR-21). Untuk server Linux (cron), lihat docs/BACKUP.md.
# Pemakaian: scripts/backup.sh [hari=30] [folder=./backups]
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
HARI="${1:-30}"
TUJUAN="${2:-$ROOT/backups}"
mkdir -p "$TUJUAN"
set -a; . <(grep -E '^DB_[A-Z_]+=' "$ROOT/.env"); set +a
CAP="$(date +%Y%m%d-%H%M)"

PGPASSWORD="$DB_PASSWORD" pg_dump -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" -d "$DB_DATABASE" -Fc -f "$TUJUAN/db-$CAP.dump"
test -s "$TUJUAN/db-$CAP.dump"
if [ -d "$ROOT/storage/app/private" ]; then
  tar -czf "$TUJUAN/berkas-$CAP.tar.gz" -C "$ROOT/storage/app" private
fi
find "$TUJUAN" -maxdepth 1 -type f \( -name 'db-*.dump' -o -name 'berkas-*.tar.gz' \) -mtime +"$HARI" -delete
echo "Cadangan selesai: $TUJUAN"
