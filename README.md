# eraCms

eraCms is an open-source CMS for building multilingual websites with Laravel 13. Manage pages, content blocks, news, translations, and media from one admin panel.

Enable a simple online store with a product catalogue, cart, and checkout. Configure AI features to suggest SEO titles and descriptions and help revise text. A local Model Context Protocol (MCP) server gives development tools access to eraCms configuration.

![eraCms sample website home page](docs/eracms-home.png)

## Requirements

- PHP 8.5 with PDO MySQL and GD, plus the extensions checked by Composer
- MySQL 8.4 recommended, Composer 2.11+, and Git
- Node.js 22.13+ and pnpm (use the version pinned in [`package.json`](package.json))

## Quick start

```sh
git clone https://github.com/marcoax/eracms.git
cd eracms
composer install
pnpm install --frozen-lockfile
pnpm run build
php artisan eracms:install
php artisan serve
```

Have an empty MySQL database or credentials that can create one. Leave `.env` absent on a fresh clone so the installer can guide you through the database setup. Open the local site at `http://127.0.0.1:8000` and sign in at the Admin Path you chose during setup. See the [installation guide](docs/installation.md) for all prompts and deployment options.

## Features

- **Content and SEO:** multilingual pages and news, reusable content blocks, a Media Library, and SEO fields for each locale.
- **Capabilities:** turn the Store, Reserved Area, newsletter, contact form, and User API on or off per installation.
- **Admin Sections:** configure fields, actions, and roles per section. Scaffold new sections with the [generator](docs/module-generator.md).
- **Store:** product catalogue, variants, price rules, cart, and checkout.
- **AI-assisted editing:** suggest SEO titles and descriptions, revise text, and generate placeholder content with a configured AI provider.
- **API and MCP:** separate User and Admin APIs, generated Admin API docs, and a local eraCms MCP server for development tools.

## Demo

The installer loads a sample site in English and Italian. Run it locally with the steps above to explore the sample content, Store, and admin panel. There is no hosted demo for this release.

## Documentation

[Installation](docs/installation.md) · [Configuration](docs/configuration.md) · [Architecture](docs/architecture.md) · [Contributing](CONTRIBUTING.md) · [Changelog](CHANGELOG.md)

## License

eraCms is available under the [MIT License](LICENSE). The repository also ships TinyMCE 4.7.9 under the LGPL and uses Nette dependencies available under BSD-3-Clause. See [third-party licenses](THIRD-PARTY-NOTICES.md) before redistributing eraCms or its assets.


[![M8ven Verified](https://m8ven.ai/badge/mcp/marcoax-eracms-gk7tgj?variant=verified&v=502520acb01deccf8920d79fc62e7360)](https://m8ven.ai/mcp/marcoax-eracms-gk7tgj?s=readme)
