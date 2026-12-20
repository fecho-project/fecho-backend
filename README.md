# fecho-backend

Сервер (Laravel 13, PostgreSQL, Reverb) и веб-плеер (Vue 3) для Fecho.

- Работает автономно как личная музыкальная библиотека с загрузкой файлов; внешний поиск ([fecho-world](https://github.com/fecho-project/fecho-world)) подключается опционально.
- Веб-клиент можно установить как PWA (по HTTPS) - открывается отдельным приложением с рабочего стола или телефона (онлайн, без офлайн-кеша).
- Регистрация закрытая (пользователей создаёт админ). Bearer-токены бессрочные и живут до выхода - они служат для разделения пользователей и их библиотек.

> Запуск вместе с `fecho-world` одним стеком - в репозитории [fecho](https://github.com/fecho-project/fecho).

![Веб-плеер](docs/screenshots/web-music.png)

## Запуск в Docker

1. Скопировать конфиг и заполнить `APP_KEY`, `DB_PASSWORD`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`:
   ```bash
   cp .env.example .env
   ```
   ```bash
   echo "APP_KEY=base64:$(openssl rand -base64 32)"
   echo "DB_PASSWORD=$(openssl rand -hex 16)"
   echo "REVERB_APP_KEY=$(openssl rand -hex 16)"
   echo "REVERB_APP_SECRET=$(openssl rand -hex 16)"
   ```
2. Поднять стек и создать админа:
   ```bash
   docker compose up -d --build
   docker compose exec backend php artisan user:create admin --admin
   ```
3. Открыть `http://localhost:8080`.

## Reverse Proxy

Внутри контейнера `backend` уже работает свой nginx (`docker/nginx.conf`): он отдаёт аудио через `X-Accel-Redirect` (не нагружая PHP) и проксирует сокеты `/app/` на `reverb`.

Если ставите перед Docker свой внешний прокси для HTTPS и домена (Nginx, Caddy, Nginx Proxy Manager, Traefik), направьте его на `http://<host>:8080`, укажите домен в `APP_URL` и включите:
- **WebSockets** (`/app/`) - для живых обновлений в вебе без перезагрузки страницы;
- **лимит тела запроса от 210 МБ** (`client_max_body_size 210m`) - иначе внешний Nginx отрежет загрузку аудио с ошибкой `413`;
- **`proxy_buffering off`** - чтобы аудио-поток уходил сразу, а не копился целиком в буфере прокси.

## Подключение fecho-world

1. Запустить [fecho-world](https://github.com/fecho-project/fecho-world) (он сам подключится к сети `fecho`).
2. Прописать в `.env`:
   ```ini
   WORLD_URL=http://world:8000
   WORLD_API_KEY=<ключ>
   ```
3. Перезапустить: `docker compose up -d`.

## Бэкап и восстановление

Бэкапить и восстанавливать нужно базу данных и медиафайлы (`audio` и `images` в `storage/app/private`). 

```bash
# Бэкап БД и медиа
docker compose exec -T db pg_dump -U fecho --clean --if-exists --no-owner fecho | gzip > fecho-db.sql.gz
docker compose exec -T backend tar czf - -C /var/www/html/storage/app/private . > fecho-media.tar.gz

# Восстановление (на запущенном стеке)
gunzip -c fecho-db.sql.gz | docker compose exec -T db psql -U fecho -d fecho
docker compose exec -T backend sh -c "tar xzf - -C /var/www/html/storage/app/private && chown -R www-data:www-data /var/www/html/storage/app/private" < fecho-media.tar.gz
```

Если в `.env` указан `MEDIA_DIR`, папку с медиа можно копировать и восстанавливать напрямую на диске без `tar`.

## Локальная разработка

PHP 8.3+, Composer, Node.js 22+, PostgreSQL 16+:
```bash
composer install && npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```
Запуск процессов: `php artisan serve`, `php artisan queue:work --queue=default,imports --sleep=1`, `php artisan reverb:start`, `npm run dev`.
Для работы сокетов с `php artisan serve` (порт 8000) добавьте в `.env` строку `VITE_REVERB_PORT=8080`. Аудио без nginx отдаётся через PHP (`AUDIO_X_ACCEL=false` по умолчанию).
Сидер создаёт пользователя `admin` / `password` и токен `local-dev`.
