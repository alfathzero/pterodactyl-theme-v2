# Alfa Theme v2 — Pterodactyl 2.0

Port `pterodactyl-theme v1.1.15` ke extension/theme system Pterodactyl 2.0. Semua fitur berupa paket `extensions/<id>/` (tidak mengubah core panel).

## Paket

| Paket | Tipe | Fitur |
|---|---|---|
| `alfa-theme` | theme | Glass UI, aurora background, skin React, login globe 3D, orb menu, announcement island, music mini player, dashboard server cards |
| `alfa-widgets` | extension | Widget dashboard (status jaringan, server saya, kuota, traffic) + admin pengumuman `/panel/widgets`; setting refresh/cache VPS dan batas pengumuman |
| `alfa-chat` | extension | Chat room `/account/chat` (polling, reaksi, mute admin, prune terjadwal); setting interval polling, batas pesan, panjang pesan, retensi |
| `alfa-leaderboard` | extension | Top CPU/RAM/Disk `/account/leaderboard` + `alfa-leaderboard:collect`; setting metrik/limit/refresh awal dan interval collector |
| `alfa-music` | extension | Playlist privat per akun `/account/music` + mini player orb; setting kuota lagu/MB dan format yang diizinkan |
| `alfa-ai-agent` | extension | AI Agent per server di menu **AI Agent** (`/server/<id>/ai`): pemilik server mengatur endpoint OpenAI-compatible + API key + model + custom instruction sendiri; agent bisa baca/tulis file, baca log, kirim command console, dan cek status server tanpa approval; riwayat percakapan per server/owner; API key terenkripsi dan tidak pernah dikirim ke browser |
| `alfa-admin-guard` | extension | Kunci area admin sensitif (nodes, locations, databases, mounts, eggs, settings, extensions, themes, widgets) khusus Admin Utama; admin lain dapat 503 + teks "Maaf area sensitif di larang di akses"; guard akun admin (hanya Admin Utama yang boleh membuat/mengubah/menghapus akun admin); blokir Application API `nodes`/`locations`/`eggs` untuk admin lain; setting ID Admin Utama + log penolakan |
| `alfa-server-privacy` | extension | Mode privasi server: admin non-utama hanya bisa melihat/mengelola server miliknya sendiri (UI, Admin API, Application API/ptla, Client API, widget dashboard); privasi API key `ptla` (admin non-utama hanya lihat/kelola key miliknya, Admin Utama lihat semua); setting log pembatasan |
| `alfa-maintenance` | extension | Maintenance mode panel: halaman `/maintenance` bergaya galaksi + lagu login otomatis, kunci semua halaman/API (kecuali Wings), admin bypass + IP whitelist, login admin tersembunyi di halaman maintenance, halaman admin `/panel/maintenance` + preview, command `alfa-maintenance:mode` |

## Pengaturan Extension

Semua extension di atas punya schema settings yang tampil di modal **Settings** halaman `/panel/extensions` (desktop & HP). Admin Utama bisa mengubah nilai lewat modal atau API `/api/admin/extensions/<id>/settings`.

| Extension | Field (default) |
|---|---|
| `alfa-chat` | `poll_seconds` 3 (1–30), `message_limit` 100 (20–500), `max_message_length` 2000 (100–10000), `prune_hours` 24 (1–720) |
| `alfa-widgets` | `vps_refresh_seconds` 15 (5–120), `vps_cache_seconds` 14 (1–60), `announcement_limit` 20 (1–100) |
| `alfa-leaderboard` | `default_metric` `cpu`/`memory`/`disk` (default `cpu`), `default_limit` 10 (5–50), `refresh_seconds` 10 (5–120), `collect_every_minutes` 1/5/15/30 (default 1) |
| `alfa-music` | `max_tracks` 25 (1–500), `max_total_mb` 300 (10–10240), `max_upload_mb` 25 (1–200), `allowed_formats` semua format (`mp3, wav, ogg, m4a, aac, flac, opus`) |
| `alfa-ai-agent` | `max_steps` 60 (1–60), `max_file_bytes` 1048576 (1024–4194304), `request_timeout` 120 (15–300), `max_models` 300 (1–1000), `max_test_models` 20 (1–100) |
| `alfa-admin-guard` | `main_admin_id` dari `PANEL_MAIN_ADMIN_ID` (wajib user ada, min 1), `log_denied` off, `log_channel` `single`/`daily` (default `single`) |
| `alfa-server-privacy` | `log_denied` off, `log_channel` `single`/`daily` (default `single`) |
| `alfa-maintenance` | `enabled` off, `title` `Maintenance`, `message`, `badge` `PEMELIHARAAN`, `brand` kosong (default nama panel), `progress` 60 (0–100, kosong = sembunyi), `eta` kosong, `admin_ids` kosong (Admin Utama otomatis ikut), `allow_ips` kosong (mendukung wildcard `*` dan CIDR) |

Field frontend (`poll_seconds`, `max_message_length`, `vps_refresh_seconds`, `default_metric`, `default_limit`, `refresh_seconds`, `max_tracks`, `max_total_mb`, `max_upload_mb`, `allowed_formats`) dikirim ke bundle lewat `ctx.config`; nilai default sama dengan perilaku sebelumnya.

## Maintenance Mode

Aktifkan lewat halaman admin **Maintenance** (`/panel/maintenance`, hanya Admin Utama/admin bypass) atau CLI:

```bash
php artisan alfa-maintenance:mode on
php artisan alfa-maintenance:mode off
php artisan alfa-maintenance:mode status
# ubah info sekaligus, contoh:
php artisan alfa-maintenance:mode on --title="Sedang Dirawat" --message="Kembali sebentar lagi." --progress=42 --eta="15 menit"
```

- Saat aktif, semua halaman web (termasuk `/auth/login` dan `/panel`) + API panel dikunci dengan halaman maintenance 503. `/api/remote` (Wings) tidak pernah diblok, jadi server tetap online.
- Halaman maintenance memutar lagu login dari `alfa-music` secara otomatis (autoplay + fallback `Ketuk untuk putar` di HP) dengan disk vinyl dan efek galaksi yang menghormati `prefers-reduced-motion`.
- Admin bypass (Admin Utama + `admin_ids`) dan IP whitelist (`allow_ips`) tetap punya akses penuh web + API. Tombol **Admin** di halaman maintenance membuka login admin tersembunyi; hanya akun admin bypass yang diterima.
- Halaman `/extensions/alfa-maintenance/maintenance` bisa dipakai untuk preview; endpoint lagu login `alfa-music` tetap terbuka agar pemutar berfungsi.

## Admin Guard

Set ID Admin Utama di modal **Settings → Alfa Admin Guard** (`main_admin_id`) atau fallback `/var/www/pterodactyl/.env` (default 1; kosong/<=0 = fail-closed kunci semua admin):

```bash
PANEL_MAIN_ADMIN_ID=1
```

Area terlarang hanya terbuka untuk Admin Utama; menu tampil bergembok dan akses langsung menghasilkan HTTP 503. Area Tags, Transfer Server, tab Startup/Mounts server, `/panel/servers/new`, `/api/application/servers*`, `/api/application/tags*`, dan `/api/application/users*` (untuk user biasa) tetap terbuka. Application API `/api/application/nodes*`, `/api/application/locations*`, dan `/api/application/eggs*` diblok untuk admin selain Admin Utama dengan HTTP 503 + teks yang sama.

### Guard akun admin

- Hanya Admin Utama yang boleh membuat akun `root_admin`, promosi/demosi `root_admin`, mengubah akun Admin Utama/admin lain, atau menghapus akun admin (berlaku untuk `/api/admin/users*`, `/api/application/users*`, dan session/account key).
- Admin non-utama tetap bisa membuat, mengubah, dan menghapus user biasa (`root_admin=false`), serta mengubah profil/password akunnya sendiri (selain `root_admin`).
- Penolakan: HTTP 403 JSON `{"message":"Hanya Admin Utama yang dapat membuat atau mengubah akun admin.","code":"ADMIN_ACCOUNT_FORBIDDEN"}`.

## Mode Privasi Server & API Key ptla

Menggunakan ID Admin Utama dari setting `alfa-admin-guard.main_admin_id` (fallback `PANEL_MAIN_ADMIN_ID=1` bila guard nonaktif; kosong/<=0 = fail-closed, semua root admin dibatasi ke server sendiri). Log pembatasan opsional lewat field `log_denied`/`log_channel` di modal Settings Alfa Server Privacy.

| Aktor | Akses server |
|---|---|
| Admin Utama | Semua server |
| Admin lain (`root_admin` selain Admin Utama) | Hanya server dengan `owner_id` = ID dirinya |
| User biasa | Tetap owner + subuser seperti bawaan panel |

- Berlaku di `/panel/servers`, `/api/admin/servers*`, `/api/application/servers*` (ptla), `/api/client` (`admin-all` ikut dibatasi), include relasi `servers`, widget dashboard, dan hitungan `servers_count`.
- Server milik orang lain diakses lewat UI/API → 404 (keberadaan server tidak dibocorkan).
- Create/update server dengan `owner_id`/`user` milik orang lain → 403.
- `ptla`/`ptlc` mengikuti pemilik token: token admin non-utama hanya membuka server milik admin tersebut.
- Proses CLI/scheduler (collector leaderboard, telemetry, queue) tidak terpengaruh.
- Privasi API key `ptla` di `/panel/api` (`/api/admin/api-keys*`): admin non-utama hanya melihat API key Application miliknya sendiri; show/update/delete key milik admin lain → 404. Admin Utama melihat dan mengelola semua key `ptla`. Secret key tetap hanya ditampilkan sekali saat key dibuat.
- API key `ptla`/`ptlc` milik sendiri tetap bisa dibuat dan dikelola lewat `/panel/api`.

## AI Agent (alfa-ai-agent)

Menu **AI Agent** muncul di navigasi server (dipin di baris navigasi, tidak masuk menu "More" di HP) hanya untuk pemilik server. Halaman: `/server/<identifier>/ai`.

- Konfigurasi per server: endpoint OpenAI-compatible (`/chat/completions` ditambahkan otomatis jika belum ada), API key, model, custom instruction, dan status aktif/nonaktif.
- **Import model otomatis** dari `GET {endpoint}/models` pakai API key + endpoint server sendiri: tombol **Import dari /models**, **Import free only** (deteksi suffix `:free` atau metadata `pricing` OpenRouter; kalau endpoint tidak punya metadata harga, semua model diimport supaya filter tidak mengosongkan daftar), **Test all models** (maks `max_test_models` per run, `max_tokens` 16), **Disable dead models**, **Remove all models**, daftar model dengan status `hidup`/`mati`/`belum dites` + toggle aktif/nonaktif; field model manual tetap bisa. Import bersifat upsert (model lama yang tidak muncul di scan tetap ada sampai **Remove all models**) dan dibatasi `max_models` total per server. Tabel `alfa_ai_agent_models`.
- API key disimpan terenkripsi (`Crypt`) di tabel `alfa_ai_agent_configs` dan tidak pernah dikirim ke browser (respons hanya `has_api_key`).
- Jawaban AI dirender sebagai Markdown aman (heading, bold, italic, inline code, code block, list, quote, link http/https) dan preview sidebar dibersihkan dari simbol Markdown.
- Chat berjalan asynchronous lewat queue worker panel (`RunAgentJob`): pesan user + progres tool disimpan bertahap dan UI polling `/conversations/{id}/progress` tiap <1 detik, jadi log pengerjaan muncul real-time. Tersedia tombol **Stop** (`/conversations/{id}/cancel`) yang dihormati di antara langkah agent. Jika worker mati/timeout, status `running` otomatis dibersihkan setelah heartbeat kedaluwarsa.
- Hanya pemilik server (`servers.owner_id` = user login) yang boleh mengakses/mengubah/mengirim chat. Non-owner ditolak 403 (atau 404 oleh privasi server). Jika owner server berubah, config + percakapan + audit + daftar model lama milik pemilik lama dihapus otomatis.
- Endpoint wajib `http(s)` publik; URL localhost/host internal/IP privat/reserved ditolak, redirect tidak diikuti.
- Tools agent: `list_files`, `read_file`, `write_file`, `server_logs` (maks 100 baris), `send_command` (console server lewat Wings), `server_status`. Semua akses tetap di volume server lewat Wings dan dicatat di `alfa_ai_agent_audit_logs` + Activity log.
- Tabel: `alfa_ai_agent_configs`, `alfa_ai_agent_conversations`, `alfa_ai_agent_messages`, `alfa_ai_agent_audit_logs`, `alfa_ai_agent_models`.
- UI: sidebar riwayat percakapan yang bisa dibuka/tutup lewat tombol hamburger (drawer di HP, panel di desktop), form konfigurasi, tes koneksi, chat dengan tampilan tool call, animasi menghormati `prefers-reduced-motion: reduce`.
- Kode frontend extension: `extensions/alfa-ai-agent/src/client/`; backend: `extensions/alfa-ai-agent/src/` + `routes/server.php` (prefix `/api/client/servers/{server}/extensions/alfa-ai-agent`).

## Instal di panel (VPS lain)

Sekali jalan pakai curl (butuh root/sudo, Node 22+, PHP 8.3, panel 2.0.0 sudah terpasang):

```bash
curl -fsSL https://raw.githubusercontent.com/alfathzero/pterodactyl-theme-v2/main/install.sh | sudo bash
```

Saat instal pertama kali, script akan meminta input satu per satu (hanya jika nilainya belum ada):
1. **ID Admin Utama** — angka `>= 1`, harus user yang ada di database panel. Disimpan ke `.env` (`PANEL_MAIN_ADMIN_ID`) dan setting `alfa-admin-guard.main_admin_id`.
2. **Link Shop Bot** — URL `http(s)://...`, disimpan ke theme setting `shop_url` (menu Orb → Shop Bot).

Link Developer memakai setting lama jika ada; kalau belum ada, otomatis default `https://t.me/ALFA21L` dan disimpan ke theme setting `dev_url`.

**Update: cukup tempel curl yang sama, tidak perlu input ulang.** Script membaca ID Admin Utama dari setting `alfa-admin-guard.main_admin_id` (fallback `.env PANEL_MAIN_ADMIN_ID`), serta link Shop/Developer dari setting `alfa-theme`. Input hanya diminta kalau nilai lama belum ada/tidak valid.

Script akan:
- menyiapkan folder `extensions/` kalau belum ada (ikut config `extensions.directory`, fallback `/var/www/pterodactyl/extensions`),
- download tarball repo dari GitHub ke folder temp (tanpa `git clone`),
- backup `.env` dan `extensions/alfa-*` lama ke `/tmp/opencode/alfa-install-backup-<timestamp>`,
- copy 9 extension ke `/var/www/pterodactyl/extensions/` (script juga otomatis mendeteksi folder `extensions/*` yang punya `extension.json`; folder yang punya `package.json` selain `alfa-theme` otomatis dianggap extension UI),
- `npm ci` di `alfa-theme` dan symlink `node_modules` ke 6 extension UI lain,
- `php artisan p:extension:dev extensions/<id> --enable` untuk `alfa-admin-guard`, `alfa-server-privacy`, `alfa-widgets`, `alfa-chat`, `alfa-leaderboard`, `alfa-music`, `alfa-ai-agent`, `alfa-maintenance`, `alfa-theme` (sekaligus build aset dan jalankan migrasi DB),
- `php artisan p:theme:activate alfa-theme`,
- simpan ID Admin Utama + link Orb, set permission `www-data`, clear cache, dan tampilkan status `p:extension:list` / `p:theme:list`,
- pasang updater otomatis (`/usr/local/bin/alfa-theme-update`) dan cron `/etc/cron.d/alfa-theme-update` (default tiap 15 menit).

Opsi env (non-interaktif / override):
```bash
sudo env MAIN_ADMIN_ID=1 SHOP_URL="https://t.me/toko-kamu" bash install.sh
# PANEL_DIR=/var/www/pterodactyl WEB_USER=www-data WEB_GROUP=www-data REPO_REF=main
# NON_INTERACTIVE=1 AUTO_UPDATE=1 AUTO_UPDATE_SCHEDULE="*/15 * * * *"
# NPM_REGISTRY=https://registry.npmjs.org/   # ganti ke mirror npm kalau perlu
```

Catatan npm: repo sudah membawa `.npmrc` + `package-lock.json` yang mengarah ke `https://registry.npmjs.org/`. Installer/updater memaksa registry npm resmi (bisa dioverride lewat `NPM_REGISTRY`) dan mengabaikan `~/.npmrc` mesin, jadi tidak gagal gara-gara mirror lokal (mis. Tencent/npmmirror).

## Update Otomatis

Setelah installer selesai, panel otomatis punya:

- binary updater: `/usr/local/bin/alfa-theme-update`
- cron: `/etc/cron.d/alfa-theme-update` (default `*/15 * * * *`)
- state commit terakhir: `/var/www/pterodactyl/storage/app/alfa-theme-update.state`
- lock: `/var/www/pterodactyl/storage/app/alfa-theme-update.lock`
- log: `/var/www/pterodactyl/storage/logs/alfa-theme-update.log`
- backup: `/tmp/opencode/alfa-auto-update-backup-<timestamp>` (disimpan 5 terakhir)

Cara kerja updater:
1. Cek commit terbaru di GitHub (`https://api.github.com/repos/alfathzero/pterodactyl-theme-v2/commits/main`).
2. Bandingkan dengan `LAST_SHA` di state file. Kalau sama, selesai tanpa perubahan.
3. Kalau ada commit baru: backup `.env` + 9 extension, download tarball commit tersebut, copy ulang semua extension (termasuk extension baru yang terdeteksi otomatis dari `extensions/*/extension.json`), `npm ci`, build + enable (`p:extension:dev ... --enable`), aktifkan `alfa-theme`.
4. Pertahankan setting Admin Utama (`alfa-admin-guard.main_admin_id`) dan link Orb (`shop_url`, `dev_url`), lalu clear cache + restart queue.
5. State file diperbarui ke commit baru; lock `flock` mencegah dua update berjalan bersamaan; log dicatat dan dipotong otomatis jika > 1 MB.

Update manual sekarang (paksa walau commit sama):
```bash
sudo FORCE=1 alfa-theme-update
sudo tail -n 50 /var/www/pterodactyl/storage/logs/alfa-theme-update.log
```

Matikan auto-update:
```bash
sudo rm -f /etc/cron.d/alfa-theme-update
# atau saat install: AUTO_UPDATE=0
```

Catatan: auto-update hanya memperbarui extension Alfa Theme v2 dari repo ini (9 extension, plus extension baru yang ada di folder `extensions/` repo); tidak menyentuh file core panel dan tidak menghapus data user/server/API key di database.

Bisa juga dijalankan dari hasil clone repo:
```bash
git clone https://github.com/alfathzero/pterodactyl-theme-v2.git
cd pterodactyl-theme-v2
sudo bash install.sh
```

## Uninstall

Hapus semua extension Alfa Theme v2 dari panel (butuh root/sudo):

```bash
curl -fsSL https://raw.githubusercontent.com/alfathzero/pterodactyl-theme-v2/main/uninstall.sh | sudo bash
```

Yang dilakukan script:
- backup `.env` dan `extensions/alfa-*` ke `/tmp/opencode/alfa-uninstall-backup-<timestamp>`,
- hapus cron, binary updater, state, lock, dan log auto-update,
- reset tema ke `classic` (`p:theme:reset`),
- hapus 9 extension `alfa-*` lewat `p:extension:remove <id>` (file, aset publik, setting, record install),
- opsional hapus tabel data extension (`alfa_chat_*`, `alfa_leaderboard_stats`, `alfa_music_tracks`, `alfa_announcements`, `alfa_visits`, `alfa_ai_agent_*`) + record migrasinya. Script menanyakan `[y/N]`; non-interaktif pakai `PURGE_DATA=1` untuk hapus atau `PURGE_DATA=0` untuk biarkan,
- hapus `PANEL_MAIN_ADMIN_ID` dari `.env`,
- set permission `www-data`, clear cache, restart queue, lalu tampilkan status extension/tema.

Opsi env:
```bash
sudo env PURGE_DATA=1 bash uninstall.sh
# PANEL_DIR=/var/www/pterodactyl WEB_USER=www-data WEB_GROUP=www-data BACKUP_ROOT=/tmp/opencode
```

## Rollback

```bash
php artisan p:theme:reset
php artisan p:extension:disable alfa-chat
# dst. untuk tiap extension
```
