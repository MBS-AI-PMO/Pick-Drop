# Pick-Drop on Docker

Services (see `docker-compose.yml`):

| Service | What it does |
|---|---|
| `nginx` | web server, listens on `APP_PORT` (default 8080) |
| `app` | php-fpm with the Laravel code, runs `php artisan migrate --force` on start |
| `scheduler` | `php artisan schedule:work` (ops every 5 minutes, daily trip reset, reminders) |
| `queue` | `php artisan queue:work` |
| `mysql` | MySQL 8, data kept in the `mysql` volume |

Uploaded files are kept in the `storage` volume and served at `/storage/...`.

## First run

```
cp .env.docker.example .env        # then edit the CHANGE_ME values
docker compose build
docker compose run --rm --no-deps -e RUN_MIGRATIONS=false app php artisan key:generate --show
#   paste the printed key into APP_KEY= in .env
docker compose up -d
```

Open `http://<server>:8080`.

## Everyday commands

```
docker compose ps                      # what is running
docker compose logs -f app             # app / php errors
docker compose logs -f scheduler queue
docker compose up -d --build           # deploy a new version of the code
docker compose exec app php artisan <command>
docker compose down                    # stop (data stays in the volumes)
```

## Import existing data

```
docker compose exec -T mysql mysql -uroot -p"$DB_ROOT_PASSWORD" pick-drop < backup.sql
```

Copy old uploaded files into the volume if needed:

```
docker compose cp ./storage/app/public/. app:/var/www/html/storage/app/public/
```

## Notes

- `.env` is never baked into the image; it is read at start. After changing it run `docker compose up -d --force-recreate`.
- The app runs in UTC. To use Pakistan time set `APP_TIMEZONE=Asia/Karachi` in `.env` and in `config/app.php` (`env('APP_TIMEZONE', 'UTC')`).
- Put HTTPS in front (Cloudflare tunnel, or a reverse proxy such as Caddy/nginx) and set `APP_URL` to the https address.
