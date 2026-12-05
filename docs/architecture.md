# Architecture

eraCms is a Laravel application organized around domain concepts. It uses Laravel routing, Eloquent, Blade, and Vue rather than a separate CMS runtime.

| Area | Responsibility |
| --- | --- |
| [`app/eraCms/Domain/`](../app/eraCms/Domain/) | Domain behavior such as Store pricing, checkout, media, and website Capabilities. |
| [`app/Models/`](../app/Models/) | Eloquent persistence, relationships, and the fields exposed to the administration. |
| [`app/eraCms/Admin/`](../app/eraCms/Admin/) | Shared admin routing, authorization, forms, and listings driven by Admin Section configuration. |
| [`app/eraCms/Api/`](../app/eraCms/Api/) and [`app/eraCms/Mcp/`](../app/eraCms/Mcp/) | Integrations for API consumers and local MCP clients. |
| [`resources/views/`](../resources/views/) and [`resources/js/`](../resources/js/) | Blade page rendering and Vue interfaces. |

An Admin Section, not its model, is the unit of admin access. Several sections can use the same model with different fields and roles. The User API serves website users; the Admin API represents the sections the operator can access. Public Capabilities control website availability, not operator authorization.

Use the [glossary](../GLOSSARY.md) for domain terms and the [architecture decision records](adr/) for design choices, including [section-based authorization](adr/0011-authorize-admin-writes-through-the-section.md) and [payment capture](adr/0003-capture-payment-inside-order-transaction.md).
