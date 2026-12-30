# pps-portal

One Laravel application: a portal with accounts and an admin panel, and independent Brand sites, starting with Jungle Fairies. CryptoArtHut is a separate project in its own repository.

- [Architecture and domain model](docs/architecture.md)
- [Authentication](docs/authentication.md)
- [Requirements](docs/requirements.md)
- [Architecture decisions](docs/adr/README.md)

## Local setup

You need Docker, and PHP 8.4 or later with Composer for the first install.

```sh
composer install --ignore-platform-req=ext-imagick --ignore-platform-req=ext-exif
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan passport:keys
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

| Site | Address |
|---|---|
| Portal | http://portal.localhost |
| Jungle Fairies | http://jungle-fairies.localhost |
| Super-Ninja | http://super-ninja.localhost |

The local owner account is `owner@example.com` with the password `password`. Emails are written to `storage/logs/laravel.log`.

## Daily work

```sh
./vendor/bin/sail npm run dev                  # frontend with live reload
./vendor/bin/sail artisan inertia:start-ssr    # server rendering of the built files
./vendor/bin/sail artisan queue:work           # sends emails and social posts
./vendor/bin/sail artisan schedule:work        # cancels unpaid orders
./vendor/bin/sail artisan test --compact
./vendor/bin/sail npm run types
./vendor/bin/sail pint --dirty
```

Run `artisan media:refresh-copies` after an update that adds an image size.

The admin panel of a Brand is at `/workspace/{brand}` on the portal.

## Adding a Brand

```sh
./vendor/bin/sail artisan brand:create "My Brand" my-brand.localhost --organization=Studio --owner=owner@example.com
```

`brand:register-domain` adds another domain to an existing Brand.
