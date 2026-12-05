import SwaggerUIBundle from 'swagger-ui-dist/swagger-ui-es-bundle.js';
import 'swagger-ui-dist/swagger-ui.css';

/**
 * Renders the signed-in operator's OpenAPI document. Module scripts run in order, so the admin app
 * has already mounted #app; the container is v-pre, so Vue leaves Swagger's DOM alone.
 */
const container = document.getElementById('api-docs-swagger');

if (container) {
    SwaggerUIBundle({
        domNode: container,
        url: container.dataset.url,
        deepLinking: true,
        persistAuthorization: false,
    });
}
