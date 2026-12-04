#!/usr/bin/env bash
# Backup harian LHQC di VPS (dijalankan root lewat /etc/cron.d/lhqc-backup).
#
# Hasil di ~/lhqc-production/backups/:
#   lhqc-db-YYYYmmdd-HHMMSS.sql.gz        dump database quality_control
#   lhqc-storage-YYYYmmdd-HHMMSS.tar.gz   isi volume storage Laravel
# Disimpan 14 hari. Sanserver menarik (pull) file ini, VPS tidak mengirim ke mana pun.
set -euo pipefail

APP_DIR=/home/ubuntu/lhqc-production
BACKUP_DIR="$APP_DIR/backups"
KEEP_DAYS=14
OWNER=ubuntu
MYSQL_CONTAINER=lhqc-mysql-1
STORAGE_VOLUME_DIR=/var/lib/docker/volumes/lhqc_storage/_data

STAMP=$(TZ=Asia/Jakarta date +%Y%m%d-%H%M%S)
DB_FILE="$BACKUP_DIR/lhqc-db-$STAMP.sql.gz"
STORAGE_FILE="$BACKUP_DIR/lhqc-storage-$STAMP.tar.gz"

log() { echo "[$(TZ=Asia/Jakarta date '+%F %T')] $*"; }

mkdir -p "$BACKUP_DIR"
chown "$OWNER:$OWNER" "$BACKUP_DIR"
chmod 750 "$BACKUP_DIR"
umask 027

# 1. Dump database. Password dibaca dari environment container, tidak muncul di command line.
log "Dump database..."
docker exec "$MYSQL_CONTAINER" sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --quick --routines --triggers --no-tablespaces --databases "$MYSQL_DATABASE"' \
    | gzip -9 > "$DB_FILE.tmp"

# Validasi: gzip utuh dan dump selesai sampai akhir.
gzip -t "$DB_FILE.tmp"
if ! zcat "$DB_FILE.tmp" | tail -n 1 | grep -q "Dump completed"; then
    log "GAGAL: dump database tidak lengkap."
    rm -f "$DB_FILE.tmp"
    exit 1
fi
mv "$DB_FILE.tmp" "$DB_FILE"

# 2. Arsip storage Laravel.
log "Arsip storage..."
tar -czf "$STORAGE_FILE.tmp" -C "$STORAGE_VOLUME_DIR" .
mv "$STORAGE_FILE.tmp" "$STORAGE_FILE"

chown "$OWNER:$OWNER" "$DB_FILE" "$STORAGE_FILE"
chmod 640 "$DB_FILE" "$STORAGE_FILE"

# 3. Hapus backup lebih dari KEEP_DAYS hari.
find "$BACKUP_DIR" -maxdepth 1 -type f -name 'lhqc-*.gz' -mtime +"$KEEP_DAYS" -print -delete

log "Selesai: $(basename "$DB_FILE") ($(du -h "$DB_FILE" | cut -f1)), $(basename "$STORAGE_FILE") ($(du -h "$STORAGE_FILE" | cut -f1))"
