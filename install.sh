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
# Input interaktif saat berjalan (hanya jika nilai belum ada/tidak valid):
#   1. ID Admin Utama
#   2. Link Shop Bot (Orb -> "Shop Bot")
# Link Developer memakai setting lama atau default https://t.me/ALFA21L.
#
# Update: cukup jalankan ulang script yang sama. Nilai ID Admin Utama, Link Shop,
# dan Link Developer dibaca dari setting panel lama; input hanya diminta jika belum ada.
#
# Env opsional (untuk non-interaktif):
#   PANEL_DIR=/var/www/pterodactyl
#   WEB_USER=www-data
#   WEB_GROUP=www-data
#   MAIN_ADMIN_ID=1
#   SHOP_URL=https://t.me/...
#   DEV_URL=https://t.me/ALFA21L
#   NON_INTERACTIVE=1
#   AUTO_UPDATE=1            # 1 = pasang cron auto-update (default), 0 = lewati
#   AUTO_UPDATE_SCHEDULE="*/15 * * * *"
#   STATE_FILE=/var/www/pterodactyl/storage/app/alfa-theme-update.state
#   UPDATER_BIN=/usr/local/bin/alfa-theme-update
#   CRON_FILE=/etc/cron.d/alfa-theme-update
#   REMOTE_SHA_URL=https://api.github.com/repos/alfathzero/pterodactyl-theme-v2/commits/main
#   REPO_REF=main
#   PHP_BIN=php
#   NPM_REGISTRY=https://registry.npmjs.org/   # registry npm untuk dependency frontend

set -euo pipefail

PANEL_DIR="${PANEL_DIR:-/var/www/pterodactyl}"
WEB_USER="${WEB_USER:-www-data}"
WEB_GROUP="${WEB_GROUP:-www-data}"
REPO_OWNER="alfathzero"
REPO_NAME="pterodactyl-theme-v2"
REPO_REF="${REPO_REF:-main}"
REPO_TARBALL_URL="${REPO_TARBALL_URL:-https://codeload.github.com/${REPO_OWNER}/${REPO_NAME}/tar.gz/refs/heads/${REPO_REF}}"
REMOTE_SHA_URL="${REMOTE_SHA_URL:-https://api.github.com/repos/${REPO_OWNER}/${REPO_NAME}/commits/${REPO_REF}}"
PHP_BIN="${PHP_BIN:-}"
NPM_REGISTRY="${NPM_REGISTRY:-https://registry.npmjs.org/}"
DEV_URL="${DEV_URL:-}"
NON_INTERACTIVE="${NON_INTERACTIVE:-0}"
AUTO_UPDATE="${AUTO_UPDATE:-1}"
AUTO_UPDATE_SCHEDULE="${AUTO_UPDATE_SCHEDULE:-*/15 * * * *}"
STATE_FILE="${STATE_FILE:-$PANEL_DIR/storage/app/alfa-theme-update.state}"
UPDATER_BIN="${UPDATER_BIN:-/usr/local/bin/alfa-theme-update}"
CRON_FILE="${CRON_FILE:-/etc/cron.d/alfa-theme-update}"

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

TMP_DIR=""
cleanup() {
    if [[ -n "$TMP_DIR" && -d "$TMP_DIR" ]]; then
        rm -rf "$TMP_DIR"
    fi
}
trap cleanup EXIT

log() { printf '\n[alfa-install] %s\n' "$*"; }
fail() { printf '\n[alfa-install] ERROR: %s\n' "$*" >&2; exit 1; }

# Bersihkan URL mirror lama di lockfile (mis. Tencent) agar npm ci tidak gagal di server lain.
fix_lockfile_registry() {
    local lockfile="$1"
    [[ -f "$lockfile" ]] || return 0
    if grep -qE 'https?://mirrors\.tencentyun\.com/npm/' "$lockfile"; then
        sed -i -E 's#https?://mirrors\.tencentyun\.com/npm/#https://registry.npmjs.org/#g' "$lockfile"
    fi
}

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

interactive_allowed() {
    [[ "$NON_INTERACTIVE" != "1" && "$HAS_TTY" -eq 1 ]]
}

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

resolve_remote_sha() {
    local json
    json="$(curl -fsSL --retry 2 --max-time 30 -H 'User-Agent: alfa-theme-installer' "$REMOTE_SHA_URL" 2>/dev/null || true)"
    [[ -n "$json" ]] || return 1
    printf '%s' "$json" | "$PHP_BIN" -r '$d=json_decode(stream_get_contents(STDIN), true); echo is_array($d) && isset($d["sha"]) ? $d["sha"] : "";' 2>/dev/null || true
}

resolve_existing_settings() {
    local output
    EXISTING_ADMIN_ID=""
    EXISTING_SHOP_URL=""
    EXISTING_DEV_URL=""
    output="$("$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='
// ALFA_EXISTING_SETTINGS
$adminId = 0;
try {
    $value = \Pterodactyl\Facades\Extensions::settings("alfa-admin-guard")->get("main_admin_id");
    if (is_numeric($value)) { $adminId = (int) $value; }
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

    EXISTING_ADMIN_ID="$(printf '%s\n' "$output" | sed -n 's/^ALFA_EXISTING_ADMIN_ID=//p' | head -n 1)"
    EXISTING_SHOP_URL="$(printf '%s\n' "$output" | sed -n 's/^ALFA_EXISTING_SHOP_URL=//p' | head -n 1)"
    EXISTING_DEV_URL="$(printf '%s\n' "$output" | sed -n 's/^ALFA_EXISTING_DEV_URL=//p' | head -n 1)"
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
    REPO_ROOT="$SCRIPT_DIR"
    log "Pakai source extension lokal: $SRC_DIR"
else
    log "Download source extension dari GitHub ($REPO_REF)..."
    mkdir -p "$TMP_DIR/src"
    curl -fsSL --retry 3 "$REPO_TARBALL_URL" -o "$TMP_DIR/src.tar.gz"
    tar -xzf "$TMP_DIR/src.tar.gz" -C "$TMP_DIR/src"
    SRC_ROOT="$(find "$TMP_DIR/src" -mindepth 1 -maxdepth 1 -type d | head -n 1)"
    [[ -n "$SRC_ROOT" ]] || fail "Gagal mengekstrak arsip repo."
    SRC_DIR="$SRC_ROOT/extensions"
    REPO_ROOT="$SRC_ROOT"
fi

discover_extensions "$SRC_DIR"

for id in "${EXTENSIONS[@]}"; do
    [[ -f "$SRC_DIR/$id/extension.json" ]] || fail "Source extension tidak lengkap: $SRC_DIR/$id/extension.json"
done

# ---------------------------------------------------------------------------
# 2. Ambil data instalasi: env -> setting panel -> .env -> input (jika perlu)
# ---------------------------------------------------------------------------
log "Baca data instalasi"
resolve_existing_settings

ENV_FILE_ADMIN_ID="$(grep -E '^PANEL_MAIN_ADMIN_ID=' "$PANEL_DIR/.env" | tail -n 1 | cut -d= -f2- || true)"
ENV_FILE_ADMIN_ID="$(trim "$ENV_FILE_ADMIN_ID")"
ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID#\"}" ; ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID%\"}"
ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID#\'}" ; ENV_FILE_ADMIN_ID="${ENV_FILE_ADMIN_ID%\'}"

ADMIN_ID="${MAIN_ADMIN_ID:-}"
ADMIN_ID_SOURCE="env MAIN_ADMIN_ID"
if [[ -z "$ADMIN_ID" ]]; then
    if [[ -n "$EXISTING_ADMIN_ID" && "$EXISTING_ADMIN_ID" != "0" ]]; then
        ADMIN_ID="$EXISTING_ADMIN_ID"
        ADMIN_ID_SOURCE="setting panel alfa-admin-guard"
    elif [[ -n "$ENV_FILE_ADMIN_ID" ]]; then
        ADMIN_ID="$ENV_FILE_ADMIN_ID"
        ADMIN_ID_SOURCE=".env PANEL_MAIN_ADMIN_ID"
    else
        ADMIN_ID=""
        ADMIN_ID_SOURCE=""
    fi
fi

while true; do
    if [[ -z "$ADMIN_ID" ]]; then
        if ! interactive_allowed; then
            fail "Tidak ada setting ID Admin Utama. Set MAIN_ADMIN_ID atau jalankan interaktif sekali agar tersimpan."
        fi
        printf '\n' > /dev/tty
        ADMIN_ID="$(prompt_input 'ID Admin Utama (angka, user harus ada): ')"
        ADMIN_ID_SOURCE="input"
    fi
    ADMIN_ID="$(trim "$ADMIN_ID")"

    if [[ ! "$ADMIN_ID" =~ ^[0-9]+$ ]] || (( 10#$ADMIN_ID < 1 )); then
        printf '[alfa-install] ID Admin Utama harus angka >= 1.\n' >&2
        if ! interactive_allowed; then
            fail "MAIN_ADMIN_ID tidak valid."
        fi
        ADMIN_ID=""
        continue
    fi
    ADMIN_ID="$((10#$ADMIN_ID))"

    USER_CHECK="$(ALFA_ADMIN_ID="$ADMIN_ID" "$PHP_BIN" "$PANEL_DIR/artisan" tinker --execute='echo \Pterodactyl\Models\User::query()->whereKey((int) getenv("ALFA_ADMIN_ID"))->exists() ? "ALFA_YES" : "ALFA_NO";' 2>/dev/null || true)"
    if [[ "$USER_CHECK" == *ALFA_YES* ]]; then
        break
    fi
    printf '[alfa-install] User dengan ID %s tidak ditemukan di database panel.\n' "$ADMIN_ID" >&2
    if ! interactive_allowed; then
        fail "MAIN_ADMIN_ID tidak ditemukan di tabel users."
    fi
    ADMIN_ID=""
done

SHOP_URL_VALUE="${SHOP_URL:-}"
SHOP_URL_SOURCE="env SHOP_URL"
if [[ -z "$SHOP_URL_VALUE" ]]; then
    if [[ -n "$EXISTING_SHOP_URL" ]]; then
        SHOP_URL_VALUE="$EXISTING_SHOP_URL"
        SHOP_URL_SOURCE="setting panel alfa-theme"
    else
        SHOP_URL_VALUE=""
        SHOP_URL_SOURCE=""
    fi
fi

while true; do
    if [[ -z "$SHOP_URL_VALUE" ]]; then
        if ! interactive_allowed; then
            fail "Tidak ada setting Link Shop Bot. Set SHOP_URL atau jalankan interaktif sekali agar tersimpan."
        fi
        SHOP_URL_VALUE="$(prompt_input 'Link Shop Bot (contoh https://t.me/toko-kamu): ')"
        SHOP_URL_SOURCE="input"
    fi
    SHOP_URL_VALUE="$(trim "$SHOP_URL_VALUE")"

    if [[ "$SHOP_URL_VALUE" =~ ^https?://[^[:space:]]+$ ]] && [[ ${#SHOP_URL_VALUE} -le 255 ]]; then
        break
    fi
    printf '[alfa-install] Link Shop harus URL http(s) yang valid, tanpa spasi, maksimal 255 karakter.\n' >&2
    if ! interactive_allowed; then
        fail "SHOP_URL tidak valid."
    fi
    SHOP_URL_VALUE=""
done

if [[ -z "$DEV_URL" ]]; then
    if [[ -n "$EXISTING_DEV_URL" ]]; then
        DEV_URL="$EXISTING_DEV_URL"
        DEV_URL_SOURCE="setting panel alfa-theme"
    else
        DEV_URL="https://t.me/ALFA21L"
        DEV_URL_SOURCE="default"
    fi
else
    DEV_URL_SOURCE="env DEV_URL"
fi
[[ "$DEV_URL" =~ ^https?://[^[:space:]]+$ ]] || fail "DEV_URL harus URL http(s) yang valid."
[[ ${#DEV_URL} -le 255 ]] || fail "DEV_URL maksimal 255 karakter."

log "ID Admin Utama : $ADMIN_ID (dari $ADMIN_ID_SOURCE)"
log "Link Shop Bot   : $SHOP_URL_VALUE (dari $SHOP_URL_SOURCE)"
log "Link Developer  : $DEV_URL (dari $DEV_URL_SOURCE)"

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
log "Copy ${#EXTENSIONS[@]} extension ke $EXT_DIR"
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
# 9. Auto-update (cron)
# ---------------------------------------------------------------------------
if [[ "$AUTO_UPDATE" == "1" ]]; then
    [[ -f "$REPO_ROOT/alfa-theme-update.sh" ]] || fail "Script auto-update tidak ditemukan: $REPO_ROOT/alfa-theme-update.sh"
    log "Pasang auto-update: $UPDATER_BIN"
    mkdir -p "$(dirname "$UPDATER_BIN")"
    install -m 0755 "$REPO_ROOT/alfa-theme-update.sh" "$UPDATER_BIN"

    CURRENT_REMOTE_SHA="$(resolve_remote_sha || true)"
    if [[ "$CURRENT_REMOTE_SHA" =~ ^[0-9a-f]{7,40}$ ]]; then
        mkdir -p "$(dirname "$STATE_FILE")"
        {
            printf 'LAST_SHA=%s\n' "$CURRENT_REMOTE_SHA"
            printf 'UPDATED_AT=%s\n' "$(date -u '+%Y-%m-%dT%H:%M:%SZ')"
        } > "$STATE_FILE"
        chmod 0644 "$STATE_FILE"
        log "State auto-update disimpan untuk commit $CURRENT_REMOTE_SHA"
    else
        log "Peringatan: gagal cek commit terbaru; auto-update akan update pada jadwal berikutnya."
    fi

    NODE_DIR="$(dirname "$(command -v node)")"
    CRON_PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"
    if [[ ":$CRON_PATH:" != *":$NODE_DIR:"* ]]; then
        CRON_PATH="$NODE_DIR:$CRON_PATH"
    fi
    mkdir -p "$(dirname "$CRON_FILE")"
    cat > "$CRON_FILE" <<EOF
SHELL=/bin/bash
PATH=$CRON_PATH
$AUTO_UPDATE_SCHEDULE root $UPDATER_BIN >/dev/null 2>&1
EOF
    chmod 0644 "$CRON_FILE"
    log "Cron auto-update: $CRON_FILE ($AUTO_UPDATE_SCHEDULE)"

    if command -v systemctl >/dev/null 2>&1; then
        systemctl enable --now cron >/dev/null 2>&1 || systemctl enable --now crond >/dev/null 2>&1 || true
    elif command -v service >/dev/null 2>&1; then
        service cron restart >/dev/null 2>&1 || true
    fi
else
    rm -f "$CRON_FILE"
    log "Auto-update dilewati (AUTO_UPDATE=$AUTO_UPDATE)."
fi

# ---------------------------------------------------------------------------
# 10. Permission + clear cache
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
# 11. Verifikasi akhir
# ---------------------------------------------------------------------------
log "Selesai. Status extension:"
"$PHP_BIN" artisan p:extension:list
log "Status tema:"
"$PHP_BIN" artisan p:theme:list
log "Admin Utama ID: $ADMIN_ID | Shop: $SHOP_URL_VALUE | Developer: $DEV_URL"
if [[ "$AUTO_UPDATE" == "1" ]]; then
    log "Auto-update aktif via cron: $CRON_FILE (jadwal: $AUTO_UPDATE_SCHEDULE)"
fi
log "Buka /panel/extensions dan /panel/themes untuk cek."
