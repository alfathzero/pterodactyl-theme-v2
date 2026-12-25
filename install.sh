#!/usr/bin/env bash
#
# Installer Alfa Theme v2 untuk Pterodactyl 2.0.
#
# Mode 1 (curl, tanpa clone):
#   curl -fsSL https://raw.githubusercontent.com/alfathzero/pterodactyl-theme-v2/main/install.sh | sudo bash
#
# Mode 2 (dari repo lokal):
#   sudo bash install.sh
#
# Input interaktif saat berjalan:
#   1. ID Admin Utama
#   2. Link Shop Bot (Orb -> "Shop Bot")
# Link Developer memakai default https://t.me/ALFA21L.
#
# Env opsional (untuk non-interaktif):
#   PANEL_DIR=/var/www/pterodactyl
#   WEB_USER=www-data
#   WEB_GROUP=www-data
#   MAIN_ADMIN_ID=1
#   SHOP_URL=https://t.me/...
#   DEV_URL=https://t.me/ALFA21L
#   REPO_REF=main
#   PHP_BIN=php

set -euo pipefail

PANEL_DIR="${PANEL_DIR:-/var/www/pterodactyl}"
WEB_USER="${WEB_USER:-www-data}"
WEB_GROUP="${WEB_GROUP:-www-data}"
REPO_OWNER="alfathzero"
REPO_NAME="pterodactyl-theme-v2"
REPO_REF="${REPO_REF:-main}"
REPO_TARBALL_URL="https://codeload.github.com/${REPO_OWNER}/${REPO_NAME}/tar.gz/refs/heads/${REPO_REF}"
PHP_BIN="${PHP_BIN:-}"
DEV_URL="${DEV_URL:-https://t.me/ALFA21L}"

EXTENSIONS=(
    alfa-admin-guard
    alfa-server-privacy
    alfa-widgets
    alfa-chat
    alfa-leaderboard
    alfa-music
    alfa-theme
)
UI_EXTENSIONS=(
    alfa-widgets
    alfa-chat
    alfa-leaderboard
    alfa-music
)

TMP_DIR=""
cleanup() {
    if [[ -n "$TMP_DIR" && -d "$TMP_DIR" ]]; then
        rm -rf "$TMP_DIR"
    fi
}
trap cleanup EXIT

log() { printf '\n[alfa-install] %s\n' "$*"; }
fail() { printf '\n[alfa-install] ERROR: %s\n' "$*" >&2; exit 1; }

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
        fail "php tidak ditemukan. Install PHP 8.3 dulu."
    fi
fi

command -v node >/dev/null 2>&1 || fail "node tidak ditemukan. Butuh Node 22+."
command -v npm >/dev/null 2>&1 || fail "npm tidak ditemukan."
command -v curl >/dev/null 2>&1 || fail "curl tidak ditemukan."
command -v tar >/dev/null 2>&1 || fail "tar tidak ditemukan."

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

log "Siapkan folder extension: $EXT_DIR"
mkdir -p "$EXT_DIR" || fail "Gagal membuat folder extension: $EXT_DIR"
mkdir -p "$PANEL_DIR/public/assets/extensions" || fail "Gagal membuat folder aset extension."
mkdir -p "$PANEL_DIR/storage/app/extensions-tmp" || fail "Gagal membuat folder temp extension."

if grep -qE '^PTERODACTYL_EXTENSIONS_ENABLED=(false|0)$' "$PANEL_DIR/.env"; then
    fail "PTERODACTYL_EXTENSIONS_ENABLED=false di .env. Ubah ke true dulu."
fi

TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/alfa-install.XXXXXX")"

# ---------------------------------------------------------------------------
# 1. Siapkan source (lokal dari repo atau download tarball via curl)
# ---------------------------------------------------------------------------
SCRIPT_DIR=""
if [[ -n "${BASH_SOURCE[0]:-}" ]]; then
    SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" 2>/dev/null && pwd -P || true)"
fi

if [[ -n "$SCRIPT_DIR" && -d "$SCRIPT_DIR/extensions" && -f "$SCRIPT_DIR/extensions/alfa-theme/extension.json" ]]; then
    SRC_DIR="$SCRIPT_DIR/extensions"
    log "Pakai source extension lokal: $SRC_DIR"
else
    log "Download source extension dari GitHub ($REPO_REF)..."
    mkdir -p "$TMP_DIR/src"
    curl -fsSL --retry 3 "$REPO_TARBALL_URL" -o "$TMP_DIR/src.tar.gz"
    tar -xzf "$TMP_DIR/src.tar.gz" -C "$TMP_DIR/src"
    SRC_ROOT="$(find "$TMP_DIR/src" -mindepth 1 -maxdepth 1 -type d | head -n 1)"
    [[ -n "$SRC_ROOT" ]] || fail "Gagal mengekstrak arsip repo."
    SRC_DIR="$SRC_ROOT/extensions"
fi

for id in "${EXTENSIONS[@]}"; do
    [[ -f "$SRC_DIR/$id/extension.json" ]] || fail "Source extension tidak lengkap: $SRC_DIR/$id/extension.json"
done
[[ "$DEV_URL" =~ ^https?://[^[:space:]]+$ ]] || fail "DEV_URL harus URL http(s) yang valid."
[[ ${#DEV_URL} -le 255 ]] || fail "DEV_URL maksimal 255 karakter."

# ---------------------------------------------------------------------------
# 2. Input interaktif: ID Admin Utama + Link Shop
# ---------------------------------------------------------------------------
log "Masukkan data instalasi"

PENDING_MAIN_ADMIN_ID="${MAIN_ADMIN_ID:-}"
while true; do
    if [[ -n "$PENDING_MAIN_ADMIN_ID" ]]; then
        ADMIN_ID="$PENDING_MAIN_ADMIN_ID"
        PENDING_MAIN_ADMIN_ID=""
    else
        [[ "$HAS_TTY" -eq 1 ]] || fail "Tidak ada terminal interaktif. Set MAIN_ADMIN_ID dan SHOP_URL."
        printf '\n' >/dev/tty
        ADMIN_ID="$(prompt_input 'ID Admin Utama (angka, user harus ada): ')"
    fi
    ADMIN_ID="$(trim "$ADMIN_ID")"

    if [[ ! "$ADMIN_ID" =~ ^[0-9]+$ ]] || (( 10#$ADMIN_ID < 1 )); then
        printf '[alfa-install] ID Admin Utama harus angka >= 1.\n' >&2
        [[ "$HAS_TTY" -eq 1 ]] || fail "MAIN_ADMIN_ID tidak valid."
        continue
    fi
    ADMIN_ID="$((10#$ADMIN_ID))"

    USER_CHECK="$(ALFA_ADMIN_ID="$ADMIN_ID" "$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='echo \Pterodactyl\Models\User::query()->whereKey((int) getenv("ALFA_ADMIN_ID"))->exists() ? "ALFA_YES" : "ALFA_NO";' 2>/dev/null || true)"
    if [[ "$USER_CHECK" == *ALFA_YES* ]]; then
        break
    fi
    printf '[alfa-install] User dengan ID %s tidak ditemukan di database panel.\n' "$ADMIN_ID" >&2
    [[ "$HAS_TTY" -eq 1 ]] || fail "MAIN_ADMIN_ID tidak ditemukan di tabel users."
done

PENDING_SHOP_URL="${SHOP_URL:-}"
while true; do
    if [[ -n "$PENDING_SHOP_URL" ]]; then
        SHOP_URL_VALUE="$PENDING_SHOP_URL"
        PENDING_SHOP_URL=""
    else
        [[ "$HAS_TTY" -eq 1 ]] || fail "Tidak ada terminal interaktif. Set MAIN_ADMIN_ID dan SHOP_URL."
        SHOP_URL_VALUE="$(prompt_input 'Link Shop Bot (contoh https://t.me/toko-kamu): ')"
    fi
    SHOP_URL_VALUE="$(trim "$SHOP_URL_VALUE")"

    if [[ "$SHOP_URL_VALUE" =~ ^https?://[^[:space:]]+$ ]] && [[ ${#SHOP_URL_VALUE} -le 255 ]]; then
        break
    fi
    printf '[alfa-install] Link Shop harus URL http(s) yang valid, tanpa spasi, maksimal 255 karakter.\n' >&2
    [[ "$HAS_TTY" -eq 1 ]] || fail "SHOP_URL tidak valid."
done

log "ID Admin Utama : $ADMIN_ID"
log "Link Shop Bot   : $SHOP_URL_VALUE"
log "Link Developer  : $DEV_URL"

# ---------------------------------------------------------------------------
# 3. Backup extension lama + .env
# ---------------------------------------------------------------------------
BACKUP_ROOT="${BACKUP_ROOT:-/tmp/opencode}"
BACKUP_DIR="$BACKUP_ROOT/alfa-install-backup-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
cp -a "$PANEL_DIR/.env" "$BACKUP_DIR/.env"

for id in "${EXTENSIONS[@]}"; do
    if [[ -d "$EXT_DIR/$id" ]]; then
        cp -a "$EXT_DIR/$id" "$BACKUP_DIR/$id"
    fi
done
log "Backup .env dan extension lama: $BACKUP_DIR"

# ---------------------------------------------------------------------------
# 4. Copy source extension ke panel
# ---------------------------------------------------------------------------
log "Copy 7 extension ke $EXT_DIR"
for id in "${EXTENSIONS[@]}"; do
    DEST="$EXT_DIR/$id"
    mkdir -p "$DEST"
    if command -v rsync >/dev/null 2>&1; then
        rsync -a --delete --exclude node_modules --exclude dist --exclude .git "$SRC_DIR/$id/" "$DEST/"
    else
        rm -rf "$DEST"
        mkdir -p "$DEST"
        cp -a "$SRC_DIR/$id/." "$DEST/"
        rm -rf "$DEST/node_modules" "$DEST/dist"
    fi
done

# ---------------------------------------------------------------------------
# 5. Dependensi frontend
# ---------------------------------------------------------------------------
log "Install dependency frontend alfa-theme"
(
    cd "$EXT_DIR/alfa-theme"
    if [[ -f package-lock.json ]]; then
        npm ci --no-audit --no-fund || npm install --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
)

for id in "${UI_EXTENSIONS[@]}"; do
    rm -rf "$EXT_DIR/$id/node_modules"
    ln -sfn ../alfa-theme/node_modules "$EXT_DIR/$id/node_modules"
done

if [[ -d "$PANEL_DIR/packages/sdk" ]] && [[ ! -e "$PANEL_DIR/packages/sdk/node_modules" || -L "$PANEL_DIR/packages/sdk/node_modules" ]]; then
    ln -sfn "$EXT_DIR/alfa-theme/node_modules" "$PANEL_DIR/packages/sdk/node_modules"
fi

# ---------------------------------------------------------------------------
# 6. Update .env
# ---------------------------------------------------------------------------
log "Set PANEL_MAIN_ADMIN_ID=$ADMIN_ID di .env"
if grep -q '^PANEL_MAIN_ADMIN_ID=' "$PANEL_DIR/.env"; then
    sed -i -E "s|^PANEL_MAIN_ADMIN_ID=.*|PANEL_MAIN_ADMIN_ID=${ADMIN_ID}|" "$PANEL_DIR/.env"
else
    printf '\nPANEL_MAIN_ADMIN_ID=%s\n' "$ADMIN_ID" >> "$PANEL_DIR/.env"
fi

# ---------------------------------------------------------------------------
# 7. Build, publish, enable semua extension
# ---------------------------------------------------------------------------
cd "$PANEL_DIR"
for id in "${EXTENSIONS[@]}"; do
    log "Build + enable $id"
    "$PHP_BIN" artisan p:extension:dev "$EXT_DIR/$id" --enable
done

log "Aktifkan tema alfa-theme"
"$PHP_BIN" artisan p:theme:activate alfa-theme

# ---------------------------------------------------------------------------
# 8. Simpan setting guard + link Orb (theme settings)
# ---------------------------------------------------------------------------
log "Simpan ID Admin Utama, Link Shop, dan Link Developer"
SETTINGS_OUTPUT="$(ALFA_MAIN_ADMIN_ID="$ADMIN_ID" ALFA_SHOP_URL="$SHOP_URL_VALUE" ALFA_DEV_URL="$DEV_URL" "$PHP_BIN" artisan tinker --execute='
$adminId = (int) getenv("ALFA_MAIN_ADMIN_ID");
$shopUrl = (string) getenv("ALFA_SHOP_URL");
$devUrl = (string) getenv("ALFA_DEV_URL");

$guard = Pterodactyl\Facades\Extensions::settings("alfa-admin-guard");
$guard->set("main_admin_id", $adminId);

$themes = app(Pterodactyl\Services\Themes\ThemeRepository::class);
$theme = $themes->installed()->get("alfa-theme");
if ($theme === null) {
    throw new RuntimeException("Theme alfa-theme tidak ditemukan.");
}
$definition = $themes->settings($theme);
$definition->update([
    "shop_url" => $shopUrl,
    "dev_url" => $devUrl,
]);
echo "ALFA_SETTINGS_SAVED\n";
' 2>&1 || true)"

if [[ "$SETTINGS_OUTPUT" != *ALFA_SETTINGS_SAVED* ]]; then
    printf '%s\n' "$SETTINGS_OUTPUT" >&2
    fail "Gagal menyimpan setting Admin Utama / link Orb."
fi

# ---------------------------------------------------------------------------
# 9. Permission + clear cache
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
# 10. Verifikasi akhir
# ---------------------------------------------------------------------------
log "Selesai. Status extension:"
"$PHP_BIN" artisan p:extension:list
log "Status tema:"
"$PHP_BIN" artisan p:theme:list
log "Admin Utama ID: $ADMIN_ID | Shop: $SHOP_URL_VALUE | Developer: $DEV_URL"
log "Buka /panel/extensions dan /panel/themes untuk cek."
