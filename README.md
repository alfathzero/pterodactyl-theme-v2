# Alfa Theme v2 — Pterodactyl 2.0

Port `pterodactyl-theme v1.1.15` ke extension/theme system Pterodactyl 2.0. Semua fitur berupa paket `extensions/<id>/` (tidak mengubah core panel).

## Paket

| Paket | Tipe | Fitur |
|---|---|---|
| `alfa-theme` | theme | Glass UI, aurora background, skin React, login globe 3D, orb menu, announcement island, music mini player, dashboard server cards |
| `alfa-widgets` | extension | Widget dashboard (status jaringan, server saya, kuota, traffic) + admin pengumuman `/admin/widgets` |
| `alfa-chat` | extension | Chat room `/account/chat` (polling, reaksi, mute admin, prune 24h) |
| `alfa-leaderboard` | extension | Top CPU/RAM/Disk `/account/leaderboard` + `alfa-leaderboard:collect` tiap menit |
| `alfa-music` | extension | Playlist privat per akun `/account/music` + mini player orb |
| `alfa-admin-guard` | extension | Kunci area admin sensitif (nodes, locations, databases, mounts, eggs, settings, extensions, themes, widgets) khusus Admin Utama; admin lain dapat 503 + teks "Maaf area sensitif di larang di akses" |
| `alfa-server-privacy` | extension | Mode privasi server: admin non-utama hanya bisa melihat/mengelola server miliknya sendiri (UI, Admin API, Application API/ptla, Client API, widget dashboard) |

## Admin Guard

Set ID Admin Utama di `/var/www/pterodactyl/.env` (default 1; kosong/<=0 = fail-closed kunci semua admin):

```bash
PANEL_MAIN_ADMIN_ID=1
```

Area terlarang hanya terbuka untuk Admin Utama; menu tampil bergembok dan akses langsung menghasilkan HTTP 503. Area Tags, Transfer Server, tab Startup/Mounts server, `/panel/api`, `/panel/servers/new`, `/api/admin/api-keys*`, dan `/api/application/*` tetap terbuka.

## Mode Privasi Server

Menggunakan ID Admin Utama yang sama (`PANEL_MAIN_ADMIN_ID=1`; kosong/<=0 = fail-closed, semua root admin dibatasi ke server sendiri).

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
