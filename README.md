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
| `alfa-admin-guard` | extension | Kunci area admin sensitif (nodes, locations, databases, mounts, eggs, settings, extensions, themes, widgets) khusus Admin Utama; admin lain dapat 503 + teks "Maaf area sensitif di larang di akses"; guard akun admin (hanya Admin Utama yang boleh membuat/mengubah/menghapus akun admin); blokir Application API `nodes`/`locations`/`eggs` untuk admin lain; setting ID Admin Utama + log penolakan |
| `alfa-server-privacy` | extension | Mode privasi server: admin non-utama hanya bisa melihat/mengelola server miliknya sendiri (UI, Admin API, Application API/ptla, Client API, widget dashboard); privasi API key `ptla` (admin non-utama hanya lihat/kelola key miliknya, Admin Utama lihat semua); setting log pembatasan |

## Pengaturan Extension

Semua extension di atas punya schema settings yang tampil di modal **Settings** halaman `/panel/extensions` (desktop & HP). Admin Utama bisa mengubah nilai lewat modal atau API `/api/admin/extensions/<id>/settings`.

| Extension | Field (default) |
|---|---|
| `alfa-chat` | `poll_seconds` 3 (1–30), `message_limit` 100 (20–500), `max_message_length` 2000 (100–10000), `prune_hours` 24 (1–720) |
| `alfa-widgets` | `vps_refresh_seconds` 15 (5–120), `vps_cache_seconds` 14 (1–60), `announcement_limit` 20 (1–100) |
| `alfa-leaderboard` | `default_metric` `cpu`/`memory`/`disk` (default `cpu`), `default_limit` 10 (5–50), `refresh_seconds` 10 (5–120), `collect_every_minutes` 1/5/15/30 (default 1) |
| `alfa-music` | `max_tracks` 25 (1–500), `max_total_mb` 300 (10–10240), `max_upload_mb` 25 (1–200), `allowed_formats` semua format (`mp3, wav, ogg, m4a, aac, flac, opus`) |
| `alfa-admin-guard` | `main_admin_id` dari `PANEL_MAIN_ADMIN_ID` (wajib user ada, min 1), `log_denied` off, `log_channel` `single`/`daily` (default `single`) |
| `alfa-server-privacy` | `log_denied` off, `log_channel` `single`/`daily` (default `single`) |

Field frontend (`poll_seconds`, `max_message_length`, `vps_refresh_seconds`, `default_metric`, `default_limit`, `refresh_seconds`, `max_tracks`, `max_total_mb`, `max_upload_mb`, `allowed_formats`) dikirim ke bundle lewat `ctx.config`; nilai default sama dengan perilaku sebelumnya.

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
- copy 7 extension ke `/var/www/pterodactyl/extensions/`,
- `npm ci` di `alfa-theme` dan symlink `node_modules` ke 4 extension UI lain,
- `php artisan p:extension:dev extensions/<id> --enable` untuk `alfa-admin-guard`, `alfa-server-privacy`, `alfa-widgets`, `alfa-chat`, `alfa-leaderboard`, `alfa-music`, `alfa-theme` (sekaligus build aset dan jalankan migrasi DB),
- `php artisan p:theme:activate alfa-theme`,
- simpan ID Admin Utama + link Orb, set permission `www-data`, clear cache, dan tampilkan status `p:extension:list` / `p:theme:list`,
- pasang updater otomatis (`/usr/local/bin/alfa-theme-update`) dan cron `/etc/cron.d/alfa-theme-update` (default tiap 15 menit).

Opsi env (non-interaktif / override):
```bash
sudo env MAIN_ADMIN_ID=1 SHOP_URL="https://t.me/toko-kamu" bash install.sh
# PANEL_DIR=/var/www/pterodactyl WEB_USER=www-data WEB_GROUP=www-data REPO_REF=main
# NON_INTERACTIVE=1 AUTO_UPDATE=1 AUTO_UPDATE_SCHEDULE="*/15 * * * *"
```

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
3. Kalau ada commit baru: backup `.env` + 7 extension, download tarball commit tersebut, copy ulang extension, `npm ci`, build + enable (`p:extension:dev ... --enable`), aktifkan `alfa-theme`.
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

Catatan: auto-update hanya memperbarui 7 extension Alfa Theme v2 dari repo ini; tidak menyentuh file core panel dan tidak menghapus data user/server/API key di database.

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
- hapus 7 extension `alfa-*` lewat `p:extension:remove <id>` (file, aset publik, setting, record install),
- opsional hapus tabel data extension (`alfa_chat_*`, `alfa_leaderboard_stats`, `alfa_music_tracks`, `alfa_announcements`, `alfa_visits`) + record migrasinya. Script menanyakan `[y/N]`; non-interaktif pakai `PURGE_DATA=1` untuk hapus atau `PURGE_DATA=0` untuk biarkan,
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
