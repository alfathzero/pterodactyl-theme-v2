#!/usr/bin/env bash
#
# Uninstaller Alfa Theme v2 untuk Pterodactyl 2.0.
#
# Mode 1 (curl, tanpa clone):
#   curl -fsSL https://raw.githubusercontent.com/alfathzero/pterodactyl-theme-v2/main/uninstall.sh | sudo bash
#
# Mode 2 (dari repo lokal):
#   sudo bash uninstall.sh
#
# Yang dilakukan:
#   - backup .env dan extensions/alfa-* ke /tmp/opencode/alfa-uninstall-backup-<timestamp>
#   - reset tema ke classic
#   - hapus 9 extension alfa-* (file, aset publik, setting, record install)
#   - opsional hapus tabel data extension + record migrasinya (tanya / PURGE_DATA=1)
#   - hapus PANEL_MAIN_ADMIN_ID dari .env
#   - set permission, clear cache, restart queue
#
# Env opsional (untuk non-interaktif):
#   PANEL_DIR=/var/www/pterodactyl
#   WEB_USER=www-data
#   WEB_GROUP=www-data
#   BACKUP_ROOT=/tmp/opencode
#   UPDATER_BIN=/usr/local/bin/alfa-theme-update
#   CRON_FILE=/etc/cron.d/alfa-theme-update
#   PURGE_DATA=1   # 1 = hapus tabel data extension, 0/ kosong = tanya (interaktif) / biarkan
#   PHP_BIN=php

set -euo pipefail

PANEL_DIR="${PANEL_DIR:-/var/www/pterodactyl}"
WEB_USER="${WEB_USER:-www-data}"
WEB_GROUP="${WEB_GROUP:-www-data}"
BACKUP_ROOT="${BACKUP_ROOT:-/tmp/opencode}"
UPDATER_BIN="${UPDATER_BIN:-/usr/local/bin/alfa-theme-update}"
CRON_FILE="${CRON_FILE:-/etc/cron.d/alfa-theme-update}"
STATE_FILE="${STATE_FILE:-$PANEL_DIR/storage/app/alfa-theme-update.state}"
LOCK_FILE="${LOCK_FILE:-$PANEL_DIR/storage/app/alfa-theme-update.lock}"
UPDATE_LOG_FILE="${UPDATE_LOG_FILE:-$PANEL_DIR/storage/logs/alfa-theme-update.log}"
PHP_BIN="${PHP_BIN:-}"
PURGE_DATA="${PURGE_DATA:-}"

# Urutan hapus: extension yang bergantung ke guard dulu, guard paling akhir.
EXTENSIONS=(
    alfa-server-privacy
    alfa-leaderboard
    alfa-chat
    alfa-music
    alfa-ai-agent
    alfa-maintenance
    alfa-widgets
    alfa-theme
    alfa-admin-guard
)

DATA_TABLES=(
    alfa_chat_messages
    alfa_chat_reactions
    alfa_chat_mutes
    alfa_chat_presence
    alfa_leaderboard_stats
    alfa_music_tracks
    alfa_announcements
    alfa_visits
    alfa_ai_agent_models
    alfa_ai_agent_configs
    alfa_ai_agent_conversations
    alfa_ai_agent_messages
    alfa_ai_agent_audit_logs
)

DATA_MIGRATIONS=(
    2026_12_23_000001_create_alfa_widgets_tables
    2026_12_23_000002_create_alfa_chat_tables
    2026_12_23_000003_create_alfa_leaderboard_table
    2026_12_23_000004_create_alfa_music_tracks_table
    2026_12_26_000001_create_alfa_ai_agent_tables
    2026_12_27_000001_create_alfa_ai_agent_models_table
    2026_12_27_000002_widen_alfa_ai_agent_model_column
    2026_12_30_000001_add_run_state_to_alfa_ai_agent_conversations
)

log() { printf '\n[alfa-uninstall] %s\n' "$*"; }
warn() { printf '\n[alfa-uninstall] PERINGATAN: %s\n' "$*" >&2; }
fail() { printf '\n[alfa-uninstall] ERROR: %s\n' "$*" >&2; exit 1; }

trim() {
    local value="$1"
    value="${value#"${value%%[![:space:]]*}"}"
    value="${value%"${value##*[![:space:]]}"}"
    printf '%s' "$value"
}

HAS_TTY=0
if [[ -r /dev/tty ]]; then
    HAS_TTY=1
fi

prompt_input() {
    local label="$1" answer=""
    if [[ "$HAS_TTY" -eq 1 ]]; then
        printf '%s' "$label" > /dev/tty
        IFS= read -r answer < /dev/tty || true
    else
        printf '%s' "$label" >&2
        IFS= read -r answer || true
    fi
    printf '%s' "$answer"
}

# ---------------------------------------------------------------------------
# 0. Validasi awal
# ---------------------------------------------------------------------------
if [[ "$(id -u)" -ne 0 ]]; then
    fail "Jalankan sebagai root / pakai sudo."
fi

if [[ -z "$PHP_BIN" ]]; then
    if command -v php >/dev/null 2>&1; then
        PHP_BIN="$(command -v php)"
    elif command -v php8.3 >/dev/null 2>&1; then
        PHP_BIN="$(command -v php8.3)"
    else
        fail "php tidak ditemukan."
    fi
fi

[[ -d "$PANEL_DIR" ]] || fail "Folder panel tidak ditemukan: $PANEL_DIR"
[[ -f "$PANEL_DIR/artisan" ]] || fail "File artisan tidak ditemukan di: $PANEL_DIR"
[[ -f "$PANEL_DIR/.env" ]] || fail "File .env tidak ditemukan di: $PANEL_DIR"

# Path extension ikut config panel (extensions.directory), fallback ke <panel>/extensions.
EXT_DIR="$("$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='echo "ALFA_EXT_DIR=".config("extensions.directory");' 2>/dev/null | tr -d '\r' | sed -n 's/^ALFA_EXT_DIR=//p' | head -n 1 || true)"
if [[ -z "$EXT_DIR" ]]; then
    EXT_DIR="$PANEL_DIR/extensions"
fi
if [[ "$EXT_DIR" != /* ]]; then
    EXT_DIR="$PANEL_DIR/${EXT_DIR#./}"
fi

# ---------------------------------------------------------------------------
# 1. Pilihan hapus data tabel
# ---------------------------------------------------------------------------
PURGE_DATA_VALUE=""
if [[ "$PURGE_DATA" == "1" ]]; then
    PURGE_DATA_VALUE=1
elif [[ "$PURGE_DATA" == "0" ]]; then
    PURGE_DATA_VALUE=0
elif [[ "$HAS_TTY" -eq 1 ]]; then
    printf '\n' >/dev/tty
    ANSWER="$(prompt_input 'Hapus juga tabel data extension (chat, musik, leaderboard, widget, AI Agent)? [y/N]: ')"
    ANSWER="$(trim "$ANSWER")"
    case "$ANSWER" in
        y|Y|yes|YES|ya|YA) PURGE_DATA_VALUE=1 ;;
        *) PURGE_DATA_VALUE=0 ;;
    esac
else
    PURGE_DATA_VALUE=0
fi

# ---------------------------------------------------------------------------
# 2. Backup .env + extension sebelum dihapus
# ---------------------------------------------------------------------------
BACKUP_DIR="$BACKUP_ROOT/alfa-uninstall-backup-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
cp -a "$PANEL_DIR/.env" "$BACKUP_DIR/.env"
for id in "${EXTENSIONS[@]}"; do
    if [[ -d "$EXT_DIR/$id" ]]; then
        cp -a "$EXT_DIR/$id" "$BACKUP_DIR/$id"
    fi
done
log "Backup .env dan extension: $BACKUP_DIR"

# ---------------------------------------------------------------------------
# 3. Reset tema ke classic (wajib sebelum hapus theme aktif)
# ---------------------------------------------------------------------------
log "Reset tema ke classic"
if ! (cd "$PANEL_DIR" && "$PHP_BIN" artisan p:theme:reset); then
    fail "Gagal reset tema ke classic."
fi

# ---------------------------------------------------------------------------
# 4. Hapus 9 extension lewat command resmi panel
# ---------------------------------------------------------------------------
FAILED=0
cd "$PANEL_DIR"

for id in "${EXTENSIONS[@]}"; do
    EXT_CHECK="$(ALFA_EXT_ID="$id" "$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='echo \Pterodactyl\Models\Extension::query()->where("identifier", getenv("ALFA_EXT_ID"))->exists() ? "ALFA_YES" : "ALFA_NO";' 2>/dev/null || true)"

    if [[ "$EXT_CHECK" == *ALFA_YES* ]]; then
        log "Hapus extension $id"
        if ! "$PHP_BIN" artisan p:extension:remove "$id" --no-interaction; then
            warn "Gagal menghapus extension $id lewat p:extension:remove."
            FAILED=1
        fi
    else
        log "Skip $id (tidak terpasang)"
        if [[ -d "$EXT_DIR/$id" || -d "$PANEL_DIR/public/assets/extensions/$id" ]]; then
            log "Bersihkan sisa file $id"
            rm -rf "$EXT_DIR/$id" "$PANEL_DIR/public/assets/extensions/$id"
        fi
    fi
done

# Bersihkan symlink node_modules di packages/sdk jika mengarah ke alfa-theme.
if [[ -L "$PANEL_DIR/packages/sdk/node_modules" ]]; then
    SDK_NM_TARGET="$(readlink "$PANEL_DIR/packages/sdk/node_modules" || true)"
    if [[ "$SDK_NM_TARGET" == *"alfa-theme/node_modules" ]]; then
        rm -f "$PANEL_DIR/packages/sdk/node_modules"
    fi
fi

# Bersihkan sisa setting extension Alfa (termasuk theme.shop_url / theme.dev_url).
log "Bersihkan setting extension Alfa"
SETTINGS_OUTPUT="$("$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='
$ids = ["alfa-admin-guard", "alfa-server-privacy", "alfa-widgets", "alfa-chat", "alfa-leaderboard", "alfa-music", "alfa-ai-agent", "alfa-maintenance", "alfa-theme"];
\Illuminate\Support\Facades\DB::table("extension_settings")->whereIn("extension", $ids)->delete();
echo "ALFA_SETTINGS_CLEANED\n";
' 2>&1 || true)"
if [[ "$SETTINGS_OUTPUT" != *ALFA_SETTINGS_CLEANED* ]]; then
    printf '%s\n' "$SETTINGS_OUTPUT" >&2
    warn "Gagal membersihkan sisa setting extension."
    FAILED=1
fi

# ---------------------------------------------------------------------------
# 5. Opsional: hapus tabel data extension + record migrasinya
# ---------------------------------------------------------------------------
if [[ "$PURGE_DATA_VALUE" -eq 1 ]]; then
    log "Hapus tabel data extension dan record migrasinya"
    DATA_OUTPUT="$(ALFA_TABLES="${DATA_TABLES[*]}" ALFA_MIGRATIONS="${DATA_MIGRATIONS[*]}" "$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='
$tables = preg_split("/\s+/", trim((string) getenv("ALFA_TABLES")));
$migrations = preg_split("/\s+/", trim((string) getenv("ALFA_MIGRATIONS")));
foreach ($tables as $table) {
    if ($table !== "") {
        \Illuminate\Support\Facades\Schema::dropIfExists($table);
    }
}
\Illuminate\Support\Facades\DB::table("migrations")->whereIn("migration", $migrations)->delete();
echo "ALFA_DATA_PURGED\n";
' 2>&1 || true)"
    if [[ "$DATA_OUTPUT" != *ALFA_DATA_PURGED* ]]; then
        printf '%s\n' "$DATA_OUTPUT" >&2
        warn "Gagal menghapus tabel data extension."
        FAILED=1
    fi
else
    log "Tabel data extension dibiarkan. Jalankan ulang dengan PURGE_DATA=1 kalau mau dihapus."
fi

# ---------------------------------------------------------------------------
# 6. Hapus PANEL_MAIN_ADMIN_ID dari .env
# ---------------------------------------------------------------------------
if grep -q '^PANEL_MAIN_ADMIN_ID=' "$PANEL_DIR/.env"; then
    sed -i '/^PANEL_MAIN_ADMIN_ID=/d' "$PANEL_DIR/.env"
    log "Hapus PANEL_MAIN_ADMIN_ID dari .env"
else
    log "PANEL_MAIN_ADMIN_ID tidak ada di .env"
fi

# ---------------------------------------------------------------------------
# 7. Hapus auto-update (cron, binary, state, lock, log)
# ---------------------------------------------------------------------------
log "Hapus auto-update"
rm -f "$CRON_FILE" "$UPDATER_BIN" "$UPDATER_BIN.new" "$STATE_FILE" "$LOCK_FILE" "$UPDATE_LOG_FILE"

# ---------------------------------------------------------------------------
# 8. Permission + clear cache
# ---------------------------------------------------------------------------
log "Set permission dan bersihkan cache"
for path in \
    "$EXT_DIR" \
    "$PANEL_DIR/public/assets/extensions" \
    "$PANEL_DIR/storage/app/extensions-tmp" \
    "$PANEL_DIR/storage/logs"; do
    mkdir -p "$path"
    chown -R "$WEB_USER:$WEB_GROUP" "$path"
done

"$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan queue:restart >/dev/null 2>&1 || true

# ---------------------------------------------------------------------------
# 9. Verifikasi akhir
# ---------------------------------------------------------------------------
log "Status extension:"
"$PHP_BIN" artisan p:extension:list
log "Status tema:"
"$PHP_BIN" artisan p:theme:list
log "Backup tersimpan di: $BACKUP_DIR"

if [[ "$FAILED" -ne 0 ]]; then
    fail "Uninstall selesai dengan beberapa error. Cek pesan di atas."
fi

log "Uninstall selesai."
