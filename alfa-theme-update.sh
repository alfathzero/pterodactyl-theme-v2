#!/usr/bin/env bash
#
# Auto-updater Alfa Theme v2 untuk Pterodactyl 2.0.
# Dipasang oleh install.sh dan dijalankan berkala lewat cron/systemd.
#
# Cara kerja:
#   - cek commit terbaru di GitHub (REMOTE_SHA_URL)
#   - bandingkan dengan LAST_SHA di STATE_FILE
#   - kalau sama: selesai (tidak melakukan apa-apa)
#   - kalau beda: backup, download tarball commit tersebut, copy ulang semua extension,
#     build + enable, aktifkan tema, pertahankan setting Admin Utama + link Orb,
#     clear cache, update STATE_FILE
#
# Lock file mencegah dua proses update berjalan bersamaan.
# Log ditulis ke LOG_FILE (default: <panel>/storage/logs/alfa-theme-update.log).
#
# Env opsional:
#   PANEL_DIR=/var/www/pterodactyl
#   WEB_USER=www-data
#   WEB_GROUP=www-data
#   REPO_OWNER=alfathzero
#   REPO_NAME=pterodactyl-theme-v2
#   REPO_REF=main
#   REMOTE_SHA_URL=https://api.github.com/repos/alfathzero/pterodactyl-theme-v2/commits/main
#   REPO_TARBALL_URL=   # override penuh (default pakai commit SHA)
#   STATE_FILE=/var/www/pterodactyl/storage/app/alfa-theme-update.state
#   LOCK_FILE=/var/www/pterodactyl/storage/app/alfa-theme-update.lock
#   LOG_FILE=/var/www/pterodactyl/storage/logs/alfa-theme-update.log
#   BACKUP_ROOT=/tmp/opencode
#   UPDATER_BIN=/usr/local/bin/alfa-theme-update
#   KEEP_BACKUPS=5
#   FORCE=1              # paksa update walau SHA sama
#   PHP_BIN=php
#   NPM_REGISTRY=https://registry.npmjs.org/   # registry npm untuk dependency frontend

set -euo pipefail

PANEL_DIR="${PANEL_DIR:-/var/www/pterodactyl}"
WEB_USER="${WEB_USER:-www-data}"
WEB_GROUP="${WEB_GROUP:-www-data}"
REPO_OWNER="${REPO_OWNER:-alfathzero}"
REPO_NAME="${REPO_NAME:-pterodactyl-theme-v2}"
REPO_REF="${REPO_REF:-main}"
REMOTE_SHA_URL="${REMOTE_SHA_URL:-https://api.github.com/repos/${REPO_OWNER}/${REPO_NAME}/commits/${REPO_REF}}"
REPO_TARBALL_URL="${REPO_TARBALL_URL:-}"
STATE_FILE="${STATE_FILE:-$PANEL_DIR/storage/app/alfa-theme-update.state}"
LOCK_FILE="${LOCK_FILE:-$PANEL_DIR/storage/app/alfa-theme-update.lock}"
LOG_FILE="${LOG_FILE:-$PANEL_DIR/storage/logs/alfa-theme-update.log}"
BACKUP_ROOT="${BACKUP_ROOT:-/tmp/opencode}"
UPDATER_BIN="${UPDATER_BIN:-/usr/local/bin/alfa-theme-update}"
KEEP_BACKUPS="${KEEP_BACKUPS:-5}"
FORCE="${FORCE:-0}"
PHP_BIN="${PHP_BIN:-}"
NPM_REGISTRY="${NPM_REGISTRY:-https://registry.npmjs.org/}"

EXTENSIONS=(
    alfa-admin-guard
    alfa-server-privacy
    alfa-widgets
    alfa-chat
    alfa-leaderboard
    alfa-music
    alfa-ai-agent
    alfa-maintenance
    alfa-theme
)
UI_EXTENSIONS=(
    alfa-widgets
    alfa-chat
    alfa-leaderboard
    alfa-music
    alfa-ai-agent
    alfa-maintenance
)

# Deteksi otomatis folder extension di source (extension.json), plus package.json untuk UI.
# Extension baru di repo otomatis ikut terinstall/terupdate tanpa edit script.
discover_extensions() {
    local src_dir="$1" dir id existing found found_ui
    [[ -d "$src_dir" ]] || return 0
    for dir in "$src_dir"/*/; do
        [[ -f "${dir}extension.json" ]] || continue
        id="$(basename "$dir")"
        [[ -n "$id" ]] || continue
        found=0
        for existing in "${EXTENSIONS[@]}"; do
            if [[ "$existing" == "$id" ]]; then
                found=1
                break
            fi
        done
        if [[ "$found" -eq 0 ]]; then
            # Sisipkan sebelum alfa-theme supaya tema tetap diproses paling akhir.
            local -a reordered=()
            local inserted=0
            for existing in "${EXTENSIONS[@]}"; do
                if [[ "$inserted" -eq 0 && "$existing" == "alfa-theme" ]]; then
                    reordered+=("$id")
                    inserted=1
                fi
                reordered+=("$existing")
            done
            if [[ "$inserted" -eq 0 ]]; then
                reordered+=("$id")
            fi
            EXTENSIONS=("${reordered[@]}")
        fi
        if [[ "$id" != "alfa-theme" && -f "${dir}package.json" ]]; then
            found_ui=0
            for existing in "${UI_EXTENSIONS[@]}"; do
                if [[ "$existing" == "$id" ]]; then
                    found_ui=1
                    break
                fi
            done
            if [[ "$found_ui" -eq 0 ]]; then
                UI_EXTENSIONS+=("$id")
            fi
        fi
    done
}

log() {
    local line
    line="[$(date '+%Y-%m-%d %H:%M:%S')] [alfa-update] $*"
    printf '%s\n' "$line"
    if [[ -n "$LOG_FILE" ]]; then
        mkdir -p "$(dirname "$LOG_FILE")" 2>/dev/null || true
        printf '%s\n' "$line" >> "$LOG_FILE" 2>/dev/null || true
    fi
}

fail() {
    log "ERROR: $*"
    exit 1
}

# Bersihkan URL mirror lama di lockfile (mis. Tencent) agar npm ci tidak gagal di server lain.
fix_lockfile_registry() {
    local lockfile="$1"
    [[ -f "$lockfile" ]] || return 0
    if grep -qE 'https?://mirrors\.tencentyun\.com/npm/' "$lockfile"; then
        sed -i -E 's#https?://mirrors\.tencentyun\.com/npm/#https://registry.npmjs.org/#g' "$lockfile"
    fi
}

on_error() {
    local code=$?
    log "ERROR: perintah gagal (exit $code) di baris $1: $2"
}
trap 'on_error "$LINENO" "$BASH_COMMAND"' ERR

trim() {
    local value="$1"
    value="${value#"${value%%[![:space:]]*}"}"
    value="${value%"${value##*[![:space:]]}"}"
    printf '%s' "$value"
}

# Log jangan sampai membengkak tanpa batas.
if [[ -n "$LOG_FILE" && -f "$LOG_FILE" ]]; then
    LOG_SIZE="$(wc -c < "$LOG_FILE" 2>/dev/null || echo 0)"
    if [[ "$LOG_SIZE" -gt 1048576 ]]; then
        tail -n 500 "$LOG_FILE" > "$LOG_FILE.tmp" 2>/dev/null && mv -f "$LOG_FILE.tmp" "$LOG_FILE" || true
    fi
fi

# ---------------------------------------------------------------------------
# 0. Validasi awal + lock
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

for cmd in curl tar node npm rsync; do
    if [[ "$cmd" == "rsync" ]]; then
        continue
    fi
    command -v "$cmd" >/dev/null 2>&1 || fail "$cmd tidak ditemukan."
done

mkdir -p "$(dirname "$LOCK_FILE")" "$(dirname "$STATE_FILE")" 2>/dev/null || true
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    log "Proses update lain sedang berjalan, lewati."
    exit 0
fi

TMP_DIR=""
cleanup() {
    if [[ -n "$TMP_DIR" && -d "$TMP_DIR" ]]; then
        rm -rf "$TMP_DIR"
    fi
}
trap cleanup EXIT

# ---------------------------------------------------------------------------
# 1. Cek commit terbaru
# ---------------------------------------------------------------------------
resolve_remote_sha() {
    local json
    json="$(curl -fsSL --retry 2 --max-time 30 -H 'User-Agent: alfa-theme-updater' -H 'Accept: application/vnd.github+json' "$REMOTE_SHA_URL" 2>/dev/null || true)"
    [[ -n "$json" ]] || return 1
    printf '%s' "$json" | "$PHP_BIN" -r '$d=json_decode(stream_get_contents(STDIN), true); echo is_array($d) && isset($d["sha"]) ? $d["sha"] : "";' 2>/dev/null || true
}

REMOTE_SHA="$(resolve_remote_sha || true)"
if [[ ! "$REMOTE_SHA" =~ ^[0-9a-f]{7,40}$ ]]; then
    fail "Gagal cek commit terbaru dari GitHub ($REMOTE_SHA_URL)."
fi

LAST_SHA=""
if [[ -f "$STATE_FILE" ]]; then
    LAST_SHA="$(sed -n 's/^LAST_SHA=//p' "$STATE_FILE" | head -n 1 | tr -d '\r' || true)"
fi

if [[ "$FORCE" != "1" && "$LAST_SHA" == "$REMOTE_SHA" ]]; then
    exit 0
fi

log "Update tersedia: ${LAST_SHA:-(belum ada)} -> $REMOTE_SHA"

# Path extension ikut config panel (extensions.directory), fallback ke <panel>/extensions.
EXT_DIR="$("$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='echo "ALFA_EXT_DIR=".config("extensions.directory");' 2>/dev/null | tr -d '\r' | sed -n 's/^ALFA_EXT_DIR=//p' | head -n 1 || true)"
if [[ -z "$EXT_DIR" ]]; then
    EXT_DIR="$PANEL_DIR/extensions"
fi
if [[ "$EXT_DIR" != /* ]]; then
    EXT_DIR="$PANEL_DIR/${EXT_DIR#./}"
fi

TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/alfa-update.XXXXXX")"

# ---------------------------------------------------------------------------
# 2. Download + extract tarball commit terbaru
# ---------------------------------------------------------------------------
TARBALL_URL="$REPO_TARBALL_URL"
if [[ -z "$TARBALL_URL" ]]; then
    TARBALL_URL="https://codeload.github.com/${REPO_OWNER}/${REPO_NAME}/tar.gz/${REMOTE_SHA}"
fi

log "Download source: $TARBALL_URL"
mkdir -p "$TMP_DIR/src"
curl -fsSL --retry 3 --max-time 120 "$TARBALL_URL" -o "$TMP_DIR/src.tar.gz" || fail "Gagal download tarball source."
tar -xzf "$TMP_DIR/src.tar.gz" -C "$TMP_DIR/src" || fail "Gagal mengekstrak tarball source."
SRC_ROOT="$(find "$TMP_DIR/src" -mindepth 1 -maxdepth 1 -type d | head -n 1)"
[[ -n "$SRC_ROOT" ]] || fail "Arsip source kosong."
SRC_DIR="$SRC_ROOT/extensions"
discover_extensions "$SRC_DIR"

for id in "${EXTENSIONS[@]}"; do
    [[ -f "$SRC_DIR/$id/extension.json" ]] || fail "Source extension tidak lengkap: $SRC_DIR/$id/extension.json"
done

# ---------------------------------------------------------------------------
# 3. Baca setting lama (Admin Utama + link Orb)
# ---------------------------------------------------------------------------
EXISTING_ADMIN_ID=""
EXISTING_SHOP_URL=""
EXISTING_DEV_URL=""
SETTINGS_OUTPUT="$("$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='
// ALFA_EXISTING_SETTINGS
$adminId = 0;
try {
    $value = \Pterodactyl\Facades\Extensions::settings("alfa-admin-guard")->get("main_admin_id");
    if (is_numeric($value) && (int) $value > 0) { $adminId = (int) $value; }
} catch (\Throwable) {}
$shopUrl = "";
$devUrl = "";
try {
    $themes = app(\Pterodactyl\Services\Themes\ThemeRepository::class);
    $theme = $themes->installed()->get("alfa-theme");
    if ($theme !== null) {
        $settings = $themes->settings($theme);
        $value = $settings->get("theme.shop_url");
        if (is_string($value)) { $shopUrl = $value; }
        $value = $settings->get("theme.dev_url");
        if (is_string($value)) { $devUrl = $value; }
    }
} catch (\Throwable) {}
echo "ALFA_EXISTING_ADMIN_ID=".$adminId."\n";
echo "ALFA_EXISTING_SHOP_URL=".$shopUrl."\n";
echo "ALFA_EXISTING_DEV_URL=".$devUrl."\n";
' 2>/dev/null | tr -d '\r' || true)"
EXISTING_ADMIN_ID="$(printf '%s\n' "$SETTINGS_OUTPUT" | sed -n 's/^ALFA_EXISTING_ADMIN_ID=//p' | head -n 1)"
EXISTING_SHOP_URL="$(printf '%s\n' "$SETTINGS_OUTPUT" | sed -n 's/^ALFA_EXISTING_SHOP_URL=//p' | head -n 1)"
EXISTING_DEV_URL="$(printf '%s\n' "$SETTINGS_OUTPUT" | sed -n 's/^ALFA_EXISTING_DEV_URL=//p' | head -n 1)"

if [[ -z "$EXISTING_ADMIN_ID" || "$EXISTING_ADMIN_ID" == "0" ]]; then
    ENV_FILE_ADMIN_ID="$(grep -E '^PANEL_MAIN_ADMIN_ID=' "$PANEL_DIR/.env" | tail -n 1 | cut -d= -f2- || true)"
    ENV_FILE_ADMIN_ID="$(trim "$ENV_FILE_ADMIN_ID")"
    ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID#\"}" ; ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID%\"}"
    ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID#\'}" ; ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID%\'}"
    if [[ "$ENV_FILE_ADMIN_ID" =~ ^[0-9]+$ ]] && (( 10#$ENV_FILE_ADMIN_ID > 0 )); then
        EXISTING_ADMIN_ID="$((10#$ENV_FILE_ADMIN_ID))"
    else
        EXISTING_ADMIN_ID=""
    fi
fi
if [[ ! "$EXISTING_ADMIN_ID" =~ ^[0-9]+$ ]] || (( 10#$EXISTING_ADMIN_ID < 1 )); then
    EXISTING_ADMIN_ID=""
fi

# ---------------------------------------------------------------------------
# 4. Backup .env + extension lama
# ---------------------------------------------------------------------------
BACKUP_DIR="$BACKUP_ROOT/alfa-auto-update-backup-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
cp -a "$PANEL_DIR/.env" "$BACKUP_DIR/.env"
for id in "${EXTENSIONS[@]}"; do
    if [[ -d "$EXT_DIR/$id" ]]; then
        cp -a "$EXT_DIR/$id" "$BACKUP_DIR/$id"
    fi
done
log "Backup tersimpan di: $BACKUP_DIR"

prune_backups() {
    local dirs=()
    mapfile -t dirs < <(find "$BACKUP_ROOT" -mindepth 1 -maxdepth 1 -type d -name 'alfa-auto-update-backup-*' 2>/dev/null | sort -r)
    local i
    for ((i = KEEP_BACKUPS; i < ${#dirs[@]}; i++)); do
        rm -rf "${dirs[$i]}"
    done
}

# ---------------------------------------------------------------------------
# 5. Copy extension baru
# ---------------------------------------------------------------------------
log "Copy ${#EXTENSIONS[@]} extension ke $EXT_DIR"
mkdir -p "$EXT_DIR" "$PANEL_DIR/public/assets/extensions" "$PANEL_DIR/storage/app/extensions-tmp"
for id in "${EXTENSIONS[@]}"; do
    DEST="$EXT_DIR/$id"
    mkdir -p "$DEST"
    if command -v rsync >/dev/null 2>&1; then
        rsync -a --delete --exclude node_modules --exclude dist --exclude .git --exclude vendor "$SRC_DIR/$id/" "$DEST/"
    else
        VENDOR_TMP=""
        if [[ -d "$DEST/vendor" ]]; then
            VENDOR_TMP="$(mktemp -d)"
            cp -a "$DEST/vendor/." "$VENDOR_TMP/"
        fi
        rm -rf "$DEST"
        mkdir -p "$DEST"
        cp -a "$SRC_DIR/$id/." "$DEST/"
        rm -rf "$DEST/node_modules" "$DEST/dist"
        if [[ -n "$VENDOR_TMP" ]]; then
            mkdir -p "$DEST/vendor"
            cp -a "$VENDOR_TMP/." "$DEST/vendor/"
            rm -rf "$VENDOR_TMP"
        fi
    fi
done
for id in "${EXTENSIONS[@]}"; do
    if [[ -f "$EXT_DIR/$id/composer.lock" && ! -f "$EXT_DIR/$id/vendor/autoload.php" ]]; then
        log "Install dependency PHP $id"
        (
            cd "$EXT_DIR/$id"
            COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist
        ) || fail "Gagal install dependency PHP $id."
    fi
done

# ---------------------------------------------------------------------------
# 6. Dependensi frontend
# ---------------------------------------------------------------------------
log "Install dependency frontend alfa-theme"
(
    cd "$EXT_DIR/alfa-theme"
    fix_lockfile_registry "$EXT_DIR/alfa-theme/package-lock.json"
    export NPM_CONFIG_REGISTRY="$NPM_REGISTRY"
    export NPM_CONFIG_USERCONFIG="${NPM_CONFIG_USERCONFIG:-/dev/null}"
    if [[ -f package-lock.json ]]; then
        npm ci --no-audit --no-fund || npm install --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
) || fail "Gagal install dependency frontend alfa-theme."

for id in "${UI_EXTENSIONS[@]}"; do
    rm -rf "$EXT_DIR/$id/node_modules"
    ln -sfn ../alfa-theme/node_modules "$EXT_DIR/$id/node_modules"
done

if [[ -d "$PANEL_DIR/packages/sdk" ]] && [[ ! -e "$PANEL_DIR/packages/sdk/node_modules" || -L "$PANEL_DIR/packages/sdk/node_modules" ]]; then
    ln -sfn "$EXT_DIR/alfa-theme/node_modules" "$PANEL_DIR/packages/sdk/node_modules"
fi

# ---------------------------------------------------------------------------
# 7. Build, publish, enable semua extension + aktifkan tema
# ---------------------------------------------------------------------------
cd "$PANEL_DIR"
for id in "${EXTENSIONS[@]}"; do
    log "Build + enable $id"
    "$PHP_BIN" artisan p:extension:dev "$EXT_DIR/$id" --enable || fail "Gagal build/enable extension $id."
done

log "Aktifkan tema alfa-theme"
"$PHP_BIN" artisan p:theme:activate alfa-theme || fail "Gagal mengaktifkan tema alfa-theme."

# ---------------------------------------------------------------------------
# 8. Pertahankan setting Admin Utama + link Orb
# ---------------------------------------------------------------------------
log "Simpan ulang setting Admin Utama/link Orb lama (jika ada)"
SETTINGS_SAVE_OUTPUT="$(ALFA_MAIN_ADMIN_ID="$EXISTING_ADMIN_ID" ALFA_SHOP_URL="$EXISTING_SHOP_URL" ALFA_DEV_URL="$EXISTING_DEV_URL" "$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='
$adminId = trim((string) getenv("ALFA_MAIN_ADMIN_ID"));
$shopUrl = (string) getenv("ALFA_SHOP_URL");
$devUrl = (string) getenv("ALFA_DEV_URL");
$saved = false;
if ($adminId !== "" && (int) $adminId > 0) {
    \Pterodactyl\Facades\Extensions::settings("alfa-admin-guard")->set("main_admin_id", (int) $adminId);
    $saved = true;
}
if ($shopUrl !== "" || $devUrl !== "") {
    $themes = app(\Pterodactyl\Services\Themes\ThemeRepository::class);
    $theme = $themes->installed()->get("alfa-theme");
    if ($theme !== null) {
        $definition = $themes->settings($theme);
        $payload = [];
        if ($shopUrl !== "") { $payload["shop_url"] = $shopUrl; }
        if ($devUrl !== "") { $payload["dev_url"] = $devUrl; }
        if ($payload !== []) {
            $definition->update($payload);
            $saved = true;
        }
    }
}
echo $saved ? "ALFA_UPDATE_SETTINGS_SAVED\n" : "ALFA_UPDATE_SETTINGS_SKIPPED\n";
' 2>&1 || true)"

if [[ "$SETTINGS_SAVE_OUTPUT" == *ALFA_UPDATE_SETTINGS_SAVED* ]]; then
    log "Setting Admin Utama/link Orb dipertahankan."
elif [[ "$SETTINGS_SAVE_OUTPUT" == *ALFA_UPDATE_SETTINGS_SKIPPED* ]]; then
    log "Tidak ada setting Admin Utama/link Orb yang bisa disimpan ulang; setting lama di database tetap dipakai."
else
    log "PERINGATAN: gagal menyimpan ulang setting Admin Utama/link Orb."
fi

if [[ -n "$EXISTING_ADMIN_ID" && "$EXISTING_ADMIN_ID" != "0" ]] && ! grep -q '^PANEL_MAIN_ADMIN_ID=' "$PANEL_DIR/.env"; then
    printf '\nPANEL_MAIN_ADMIN_ID=%s\n' "$EXISTING_ADMIN_ID" >> "$PANEL_DIR/.env"
fi

# Update binary updater sendiri kalau versinya berubah (atomic replace).
if [[ -f "$SRC_ROOT/alfa-theme-update.sh" ]]; then
    if [[ ! -f "$UPDATER_BIN" ]] || ! cmp -s "$SRC_ROOT/alfa-theme-update.sh" "$UPDATER_BIN"; then
        mkdir -p "$(dirname "$UPDATER_BIN")"
        install -m 0755 "$SRC_ROOT/alfa-theme-update.sh" "$UPDATER_BIN.new"
        mv -f "$UPDATER_BIN.new" "$UPDATER_BIN"
        log "Update binary updater: $UPDATER_BIN"
    fi
fi

# ---------------------------------------------------------------------------
# 9. Permission + clear cache
# ---------------------------------------------------------------------------
for path in \
    "$EXT_DIR" \
    "$PANEL_DIR/public/assets/extensions" \
    "$PANEL_DIR/storage/app/extensions-tmp" \
    "$PANEL_DIR/storage/logs"; do
    mkdir -p "$path"
    chown -R "$WEB_USER:$WEB_GROUP" "$path" 2>/dev/null || true
done

"$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan queue:restart >/dev/null 2>&1 || true

if command -v systemctl >/dev/null 2>&1; then
    for fpm_svc in $(systemctl list-units --type=service --state=active --no-legend 'php*-fpm.service' 2>/dev/null | awk '{print $1}'); do
        systemctl reload "$fpm_svc" >/dev/null 2>&1 || true
    done
fi

# ---------------------------------------------------------------------------
# 10. Simpan state + rotasi backup
# ---------------------------------------------------------------------------
STATE_TMP="$STATE_FILE.tmp.$$"
{
    printf 'LAST_SHA=%s\n' "$REMOTE_SHA"
    printf 'UPDATED_AT=%s\n' "$(date -u '+%Y-%m-%dT%H:%M:%SZ')"
} > "$STATE_TMP"
chmod 0644 "$STATE_TMP"
mv -f "$STATE_TMP" "$STATE_FILE"

prune_backups

log "Selesai update ke commit $REMOTE_SHA. Backup: $BACKUP_DIR"
