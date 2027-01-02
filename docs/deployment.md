# Deployment

One Linux server with Docker runs everything. Nothing here depends on a particular hosting provider. The reasons are in [ADR 0032](adr/0032-single-server-deployment.md).

| Container | Does |
|---|---|
| `web` | HTTPS and all sites |
| `ssr` | renders Brand pages for search engines |
| `queue`, `scheduler` | emails, social posts, unpaid orders |
| `pgsql` | database |
| `backup` | a copy of the database every day, kept for 14 days |

Uploaded files and the sign-in keys are in `data/storage`, database copies are in `data/backups`, and settings are in `.env`. All three stay out of Git.

## How a release works

Every push to `main` starts the [workflow](../.github/workflows/main.yml) on GitHub:

1. **Test:** code style, types, build and all tests. A failure stops everything.
2. **Images:** builds the `app` and `ssr` images and stores them in GitHub's container registry under the commit's ID.
3. **Deploy:** copies `compose.production.yaml` and `deploy/` to the server and runs `deploy/deploy.sh` there. It saves the database, updates it and starts the new version; the sites are offline for a few seconds.

Deploying is off until `DEPLOY_ENABLED` is set, as described below. Pull requests only run the tests.

## Prepare the server, once

1. Create a server with Ubuntu LTS, an x86 processor, at least 1 GB of memory and 25 GB of disk, and your SSH key. The containers use about 150 to 300 MB; with 1 GB, also [add swap](https://help.ubuntu.com/community/SwapFaq) of 1 GB for busy moments. Allow only ports 22, 80 and 443 in the provider's firewall.
2. Point the domains at it with an A record for each name: `pavelsokolov.app` and `junglefairiesvangvieng.com`. In Cloudflare choose **DNS only** (grey cloud). Otherwise the server cannot get its certificates.
3. Install [Docker Engine](https://docs.docker.com/engine/install/ubuntu/) with the Compose plugin. Use a normal user in the `docker` group whose ID is 1000 (check with `id -u`), because the containers write files as that user.
4. Create the folder and the settings. Copy the contents of [.env.production.example](../.env.production.example) into the file, and fill in `ACME_EMAIL`, `DB_PASSWORD` and `APP_KEY`:

   ```sh
   mkdir pps-portal && cd pps-portal
   openssl rand -hex 24                       # for DB_PASSWORD
   echo "base64:$(openssl rand -base64 32)"   # for APP_KEY
   (umask 077; nano .env)
   ```

## Connect GitHub, once

1. On your computer, make a key only for deploying, and allow it on the server:

   ```sh
   ssh-keygen -t ed25519 -N '' -C github-deploy -f deploy_key
   ssh-copy-id -i deploy_key.pub USER@SERVER
   ssh-keyscan -t ed25519 SERVER              # for DEPLOY_KNOWN_HOSTS
   ```

2. In the repository settings, under "Secrets and variables", "Actions", add:

   | Kind | Name | Value |
   |---|---|---|
   | Secret | `DEPLOY_SSH_KEY` | the contents of `deploy_key` |
   | Secret | `DEPLOY_KNOWN_HOSTS` | the line printed by `ssh-keyscan` |
   | Variable | `DEPLOY_SERVER` | `USER@SERVER` |
   | Variable | `DEPLOY_ENABLED` | `true` |

   `SERVER` must be written the same way everywhere. Then delete both `deploy_key` files. Whoever has this key controls the server, so give write access to the repository only to people you trust with it.

3. Push to `main`, or open the last run under Actions and choose "Re-run all jobs".

Save `APP_KEY` in a password manager. Without it, saved social tokens and sign-in secrets cannot be read.

Then choose one of the two ways below.

### Start empty

1. Register at `https://pavelsokolov.app`. Until email is set up, the confirmation link is in `docker compose logs queue web`.
2. Create the Organization and its Brands:

   ```sh
   docker compose exec web php artisan user:superadmin YOUR_EMAIL
   ```

   Add them in the portal under Organizations, or copy your setup file to `data/storage` and run `docker compose exec web php artisan portal:import storage/NAME.json`. Use the real domain names in it.

### Move the local content

This keeps the texts, photos, products, accounts and social tokens entered on your computer.

1. Put the `APP_KEY` from the local `.env` in the server's `.env`, and run `docker compose up -d`.
2. On your computer, save the database and the files, then copy them over:

   ```sh
   ./vendor/bin/sail exec -T pgsql sh -c 'pg_dump -U "$POSTGRES_USER" --format=custom --no-owner "$POSTGRES_DB"' > local.dump
   scp local.dump USER@SERVER:pps-portal/data/backups/
   tar -cz -C storage app/private app/public | ssh USER@SERVER 'tar -xz -C pps-portal/data/storage'
   rm local.dump
   ```

3. On the server, restore it and add the real domain:

   ```sh
   deploy/restore.sh local.dump
   docker compose exec web php artisan brand:register-domain jungle-fairies junglefairiesvangvieng.com --primary
   ```

4. In the portal under Organizations, remove the `.localhost` names.
5. Delete the development accounts, because their passwords are public:

   ```sh
   docker compose exec web php artisan tinker --execute 'App\Models\User::whereIn("email", ["owner@example.com", "test@example.com"])->get()->each->delete();'
   ```

   It stops with an error if such an account still manages uploaded media. In that case change its password instead.

## Changes and going back

To release, push to `main`. After a change in `.env` on the server, run `docker compose up -d` there.

To go back to an earlier version, run `deploy/deploy.sh COMMIT_ID` on the server. It keeps the images of about the last two weeks. This does not undo database changes; if the old version cannot work with them, restore the copy made before the update as well.

## Domains and certificates

Add a domain in the portal under Organizations and point its A record at the server. The first visit takes a few seconds, because the certificate is requested then. Domains that are not in the portal get no certificate. `www.` is a separate name: add it too if you want it.

`APP_URL` is hard to change later, because accounts on every Brand site depend on it.

## Email

**Sending** goes through [Resend](https://resend.com/docs/send-with-smtp) over ordinary SMTP, so another service needs only other `MAIL_*` values. The free plan allows [3,000 emails a month, 100 a day and three domains](https://resend.com/pricing).

1. In Resend, add the domain `pavelsokolov.app` and copy the DNS records it shows to Cloudflare, as "DNS only". Wait until the domain is verified.
2. In Cloudflare, add a TXT record named `_dmarc` with the value `v=DMARC1; p=none;`.
3. Create an API key that may only send, and only from this domain. Put it in `MAIL_PASSWORD`.
4. Set `MAIL_MAILER=smtp` and run `docker compose up -d`.

To test from your computer, put the same values in the local `.env` but **keep `MAIL_MAILER=log`**. Otherwise the local site would email made-up addresses, and returned emails harm the domain's reputation. This sends one email:

```sh
./vendor/bin/sail artisan tinker --execute 'Illuminate\Support\Facades\Mail::mailer("smtp")->raw("It works.", fn ($m) => $m->to("YOUR_EMAIL")->subject("Test"));'
```

**Receiving** uses Cloudflare Email Routing, which forwards an address such as `hello@pavelsokolov.app` to your own inbox [without charge](https://developers.cloudflare.com/email-service/platform/pricing/). Replies [come from your own address](https://developers.cloudflare.com/email-service/configuration/email-routing-addresses/).

## Sign-in providers and social networks

Add `https://pavelsokolov.app/auth/social/{provider}/callback` to each provider and put the keys in `.env`. Leave `FACEBOOK_REDIRECT_URI` out. Use a separate GitHub OAuth app from the one for development, because each has a single return address. See [authentication](authentication.md#setting-up-providers).

## Backups

The server makes a copy of the database every day, and `deploy/deploy.sh` makes one before each update. Uploaded files are not in it, and a copy on the same server does not help if the server is lost. So run this on your own computer, at least weekly. It needs `rsync` on both sides and fetches only what is new:

```sh
deploy/pull-copy.sh USER@SERVER ~/pps-backup
```

The folder then holds everything needed to start again, **including passwords and customer data**. Keep it on an encrypted disk. The provider's own daily backups are a good addition.

To restore the database on the server:

```sh
ls data/backups
deploy/restore.sh 2027-01-31-030000.dump
```

To move to a new server, prepare it as above with the saved `.env`, change `DEPLOY_SERVER` and `DEPLOY_KNOWN_HOSTS`, and deploy. Then copy `storage` to `data/storage`, copy the newest `.dump` to `data/backups`, and restore it.

## Checking

```sh
docker compose ps                     # web, pgsql and backup should be "healthy"
docker compose logs -f --tail=50 web
docker compose logs queue
docker stats --no-stream
```
