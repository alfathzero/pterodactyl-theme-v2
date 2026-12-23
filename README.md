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

Fase 6 (Panel Roles + isolasi + maintenance lock) belum di-port.

## Instal di panel

Copy folder `extensions/*` ke `/var/www/pterodactyl/extensions/`, lalu:

```bash
cd /var/www/pterodactyl
for e in alfa-theme alfa-widgets alfa-chat alfa-leaderboard alfa-music; do
  cd "extensions/$e" && npm install --no-audit --no-fund && npm run build && cd ../..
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
