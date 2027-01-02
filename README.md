# pps-portal

One Laravel application: a portal with accounts and an admin panel, and independent Brand sites, starting with Jungle Fairies. CryptoArtHut is a separate project in its own repository.

- [Architecture and domain model](docs/architecture.md)
- [Authentication](docs/authentication.md)
- [Requirements](docs/requirements.md)
- [Deployment](docs/deployment.md)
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
./vendor/bin/sail restart queue scheduler      # they started before the key and the tables existed
```

| Site | Address |
|---|---|
| Portal | http://portal.localhost |
| Demo Brand | http://demo.localhost |

The local superadmin is `owner@example.com` with the password `password`. Emails are written to `storage/logs/laravel.log`.

## Daily work

```sh
./vendor/bin/sail npm run dev                  # frontend with live reload
./vendor/bin/sail artisan inertia:start-ssr    # server rendering of the built files
./vendor/bin/sail artisan test --compact
./vendor/bin/sail npm run types
./vendor/bin/sail pint --dirty
```

`sail up -d` also starts two background containers: `queue` sends emails and social posts, `scheduler` cancels unpaid orders. The queue picks up changed code within 5 minutes. To apply it at once, or after any change in `.env`:

```sh
./vendor/bin/sail restart queue scheduler
./vendor/bin/sail logs -f queue                # watch the jobs
```

Run `artisan media:refresh-copies` after an update that adds an image size.

The admin panel of a Brand is at `/workspace/{brand}` on the portal.

## Organizations and Brands

Create them in the portal under "Organizations, Brands and domains", or from a file like [demo.json](database/setup/demo.json). Files you add to `database/setup` stay out of Git.

```sh
./vendor/bin/sail artisan user:superadmin me@example.com                  # a registered, verified account
./vendor/bin/sail artisan portal:import database/setup/mine.json --check  # shows what would be created
./vendor/bin/sail artisan portal:import database/setup/mine.json
```

A Brand can list many names under `domains`; the first one is the main address. `brand:create` and `brand:register-domain` do the same one at a time.

## Loading products and pages

```sh
./vendor/bin/sail artisan brand:import my-brand path/to/folder --owner=me@example.com --check
```

The folder must be inside the project, so that the container can read it. It holds one or both lists, plus the files they name:

| File | Columns (bold ones are required) |
|---|---|
| `products.csv` | **sku**, **name**, **price**, stock, category, tags, description, images, published |
| `pages.csv` | **title**, **slug**, parent, summary, file, cover, menu, position, published |

- `images` holds paths such as `images/a.jpg`, separated by `|`. Tags are separated by commas.
- `file` is an HTML or Markdown file with the text of the page. `parent` is the slug of the page it belongs to.
- `published` and `menu` are `yes` or `no`. New items stay hidden without `published`.
- Existing products (by SKU) and pages (by address) are skipped. Add `--update` to change them; columns you leave out stay as they are.
