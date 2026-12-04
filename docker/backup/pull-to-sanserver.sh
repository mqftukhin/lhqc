#!/usr/bin/env bash
# Menarik backup LHQC dari VPS produksi ke sanserver (dijalankan user san lewat crontab).
#
# Arah koneksi: sanserver -> VPS (pull). VPS tidak punya akses ke sanserver.
# Disimpan 90 hari di sanserver.
set -euo pipefail

REMOTE=ubuntu@43.163.104.49
REMOTE_DIR=/home/ubuntu/lhqc-production/backups/
DEST_DIR=/mnt/hdd/media/database/lhqc
KEEP_DAYS=90

log() { echo "[$(TZ=Asia/Jakarta date '+%F %T')] $*"; }

mkdir -p "$DEST_DIR"

log "Menarik backup dari $REMOTE..."
rsync -a --chmod=F640,D750 \
    -e "ssh -o BatchMode=yes -o ConnectTimeout=20" \
    --include='lhqc-*.gz' --exclude='*' \
    "$REMOTE:$REMOTE_DIR" "$DEST_DIR/"

# Pastikan backup database terbaru utuh.
LATEST=$(ls -1t "$DEST_DIR"/lhqc-db-*.sql.gz 2>/dev/null | head -n 1 || true)
if [ -z "$LATEST" ]; then
    log "GAGAL: belum ada file backup database."
    exit 1
fi
gzip -t "$LATEST"

# Peringatan jika backup terbaru lebih tua dari 2 hari (backup di VPS mungkin berhenti).
if [ -n "$(find "$LATEST" -mtime +1)" ]; then
    log "PERINGATAN: backup terbaru ($(basename "$LATEST")) lebih tua dari 2 hari."
fi

find "$DEST_DIR" -maxdepth 1 -type f -name 'lhqc-*.gz' -mtime +"$KEEP_DAYS" -print -delete

log "Selesai. Terbaru: $(basename "$LATEST") ($(du -h "$LATEST" | cut -f1)), total $(ls -1 "$DEST_DIR"/lhqc-db-*.sql.gz | wc -l) backup database."
