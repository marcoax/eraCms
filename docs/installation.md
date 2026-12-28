# Installation

Start with the [requirements and commands in the README](../README.md#quick-start). Use an empty MySQL database, or an account that can create one: on a fresh checkout the installer creates the database if it does not exist. Do not use a database that contains an existing site.

## Guided setup

Run `php artisan eracms:install` interactively before switching the application to production.

1. On a fresh checkout, the installer creates `.env` from `.env.example`, generates `APP_KEY`, and configures MySQL. If the template connection already works, it is retained. If `.env` already exists, configure `DB_*` yourself and run `php artisan key:generate` if the key is blank.
2. The installer imports [`db/era_install.sql`](../db/era_install.sql), including the sample content. You do not need to run migrations or a seeder for the initial install.
3. Set the Password Policy (minimum eight characters), then choose the website Capabilities and whether to enable multiple languages.
4. In a local, interactive installation, choose which Dashboard Groups and Admin Sections appear on the dashboard and sidebar. The choice updates `config/eraCms/admin/list.php`; it does not change permissions.
5. Create the First Administrator with the `su` role, choose an Admin Path, and set any allowed browser API origins. No administrator account or default password is shipped.
6. The installer runs `php artisan doctor`. Fix any reported issues and rerun `php artisan doctor`. For local use, run `php artisan serve`, then open the chosen Admin Path on the server it starts.

## Advanced configuration

- Set `APP_URL` to the final scheme and host, for example `https://cms.example.com`. See [configuration](configuration.md) for mail, Capabilities, and SEO.
- If database setup was interrupted, run `php artisan eracms:configure-database` interactively and then retry the installer. If the import has already completed, do not rerun with `--force` to recover a later step: run the remaining `eracms:configure-*` or `eracms:create-admin` commands individually as needed. Use `php artisan list eracms` to see the available commands.
- `eracms:install --force` replaces the configured database contents without confirmation. Use it only on a disposable or backed-up non-production database.
- For a live site, set `APP_ENV=production` and `APP_DEBUG=false` after installation. Keep `storage/`, `bootstrap/cache/`, and the configured upload directories writable by the application. Use `public/` as the web document root whenever possible.

### Shared hosting with a fixed document root

For Apache hosting where the project root must be the document root, use the shipped root [`index.php`](../index.php) and [`.htaccess`](../.htaccess), keeping static assets under `public/`. Set `ASSET_PUBLIC_PATH=public/` (including the trailing slash) and leave `ASSET_URL` unset. Set `APP_URL` to the site's URL without `/public`.

The shipped rewrite rules are not a complete access policy for a project-root deployment. Before going live, configure the server to serve only intended static assets under `public/` and route application URLs through the root `index.php`. With `ASSET_URL` unset, map Vite's `/build/` URLs to `public/build/` before the front-controller rewrite. Deny direct access to private files and directories, including `.env`, `.git`, `db/`, `storage/`, and `vendor/`, and prevent script execution in upload directories. If the host cannot enforce those restrictions, do not deploy with the project root exposed. Verify that assets load and that private paths return 403 or 404.
