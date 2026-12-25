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
| `alfa-admin-guard` | extension | Kunci area admin sensitif (nodes, locations, databases, mounts, eggs, settings, extensions, themes, widgets) khusus Admin Utama; admin lain dapat 503 + teks "Maaf area sensitif di larang di akses"; setting ID Admin Utama + log penolakan |
| `alfa-server-privacy` | extension | Mode privasi server: admin non-utama hanya bisa melihat/mengelola server miliknya sendiri (UI, Admin API, Application API/ptla, Client API, widget dashboard); setting log pembatasan |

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

Area terlarang hanya terbuka untuk Admin Utama; menu tampil bergembok dan akses langsung menghasilkan HTTP 503. Area Tags, Transfer Server, tab Startup/Mounts server, `/panel/api`, `/panel/servers/new`, `/api/admin/api-keys*`, dan `/api/application/*` tetap terbuka.

## Mode Privasi Server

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
- API key `ptla`/`ptlc` milik sendiri tetap bisa dibuat dan dikelola lewat `/panel/api`.

## Instal di panel

Copy folder `extensions/*` ke `/var/www/pterodactyl/extensions/`, lalu:

```bash
cd /var/www/pterodactyl
for e in alfa-theme alfa-widgets alfa-chat alfa-leaderboard alfa-music alfa-admin-guard alfa-server-privacy; do
  if [ -f "extensions/$e/package.json" ]; then
    (cd "extensions/$e" && npm install --no-audit --no-fund && npm run build)
  fi
  php artisan p:extension:doctor "extensions/$e"
  php artisan p:extension:dev "extensions/$e" --enable
done
php artisan p:theme:activate alfa-theme
chown -R www-data:www-data extensions public/assets/extensions storage/app/extensions-tmp
```

Butuh Node 22+, PHP 8.3, panel 2.0.0.

## Rollback

```bash
php artisan p:theme:reset
php artisan p:extension:disable alfa-chat
# dst. untuk tiap extension
```
