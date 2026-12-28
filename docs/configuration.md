# Configuration

## Admin Sections

[`config/eraCms/admin/list.php`](../config/eraCms/admin/list.php) defines Admin Sections and their Dashboard Groups. Start with a neighboring section or use the [generator](module-generator.md). Each section names its model and defines its roles, actions, and list configuration. The same model can back multiple sections with different settings.

A section or group marked `hidden` is omitted from its navigation surfaces; it is not an authorization rule. Use the section's `roles` and `actions` to control access and operations. Set `api` to `false` to exclude a section from the Admin API.

## Website Capabilities

Run `php artisan eracms:configure` outside production, or set these variables in the deployment environment. See [`config/eraCms/capabilities.php`](../config/eraCms/capabilities.php) for the defaults.

| Capability | Environment variable |
| --- | --- |
| Reserved Area | `ERACMS_RESERVED_AREA` |
| Store | `ERACMS_STORE_ENABLED` |
| Newsletter | `ERACMS_NEWSLETTER` |
| Contact form | `ERACMS_CONTACT_FORM` |
| User API | `ERACMS_USER_API` |

The Store requires the Reserved Area. Disabling a Capability removes its public pages or endpoints without deleting data or changing the Admin Sections. `ERACMS_LANG_ENABLED` controls multilingual website behavior separately. Configure supported locales in [`config/laravellocalization.php`](../config/laravellocalization.php).

## SEO guidelines

Write a distinct title and description for each published locale. Describe the actual page, use the site's terminology, and review the search preview before publishing. Recommended lengths are advisory. Search-engine exclusion is separate from publication.

The default editorial guidance is in [`config/eraCms/admin/seo.md`](../config/eraCms/admin/seo.md). Use the SEO Guidelines editor in the administration to save site-specific guidance. If you enable AI SEO Suggestions, check the provider's data terms first: the feature sends source content, including unsaved edits, to the configured provider.

To work from the command line, use `php artisan seo:pages` to list content, `php artisan seo:page` to read source fields, and `php artisan seo:apply` to update an existing translation. Pass `--help` to see the required options. Read commands do not change content.

## AI features

SEO Suggestions, Text Revision, and Placeholder Content each need their Setting turned on in the administration (`admin:seo_suggestion`, `admin:text_revision`, `admin:placeholder_content`) and an entry in the Admin Section (`seo_suggestion`, `text_revision`, `placeholder_content`). Set the API key of the provider in `.env`, `OPENCODE_API_KEY` by default. Provider, model, and limits are in the matching files under [`config/eraCms/admin/`](../config/eraCms/admin/). Placeholder Content uses local texts unless its driver is `ai`: see [customising AI-generated Placeholder Content](placeholder-content-ai-customisation.md).

All three send content to the configured provider when they use AI. Check its data terms first.

## Media uploads

Set accepted extensions and limits in [`config/eraCms/media.php`](../config/eraCms/media.php). Run `php artisan doctor --only=media` after changing those settings.

## Admin API and MCP

From the admin, open **API tokens → API documentation** to view the generated Swagger UI. The `/api/admin/v1/openapi.json` and `/api/admin/v1/postman.json` endpoints accept the same operator bearer token and list only the sections and fields it can read. The Admin API is configured independently of the User API in [`config/eraCms/api/routes.php`](../config/eraCms/api/routes.php).

For local MCP clients, use `php artisan mcp:start eracms`, as configured in [`.mcp.json`](../.mcp.json). Its read-only tools list and describe Admin Sections, check their configuration, list Capabilities, and [preview a generated Admin Section](module-generator.md). This is a local development integration, not a public HTTP endpoint.

## Email

Set `MAIL_MAILER`, the mail transport settings, and `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` in `.env`. The starter `log` mailer does not deliver messages. Replace all three site addresses before going live:

| Variable | Purpose |
| --- | --- |
| `ERACMS_ADMIN_EMAIL` | Administration contact |
| `ERACMS_CONTACT_EMAIL` | Website contact |
| `ERACMS_ORDER_EMAIL` | Store order notifications |

If configuration is cached, rebuild it after changing deployment settings (`php artisan config:cache`).
