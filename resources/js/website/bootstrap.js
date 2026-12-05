import _ from 'lodash';
window._ = _;

import 'bootstrap';
import { HTTP } from '../features/http-common';

/**
 * Expose the HTTP client globally for inline scripts in Blade views
 * (e.g. components/website/users/avatar.blade.php).
 */
window.HTTP = HTTP;

/**
 * The fetch-based HTTP client reads the CSRF token from this meta tag on
 * every request, so warn early when it is missing.
 */

let token = document.head.querySelector('meta[name="csrf-token"]');

if (!token) {
	console.error('CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token');
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

// import Echo from 'laravel-echo';

// import Pusher from 'pusher-js';
// window.Pusher = Pusher;

// window.Echo = new Echo({
//     broadcaster: 'pusher',
//     key: import.meta.env.VITE_PUSHER_APP_KEY,
//     wsHost: import.meta.env.VITE_PUSHER_HOST ?? `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
//     wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
//     wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
//     forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
//     enabledTransports: ['ws', 'wss'],
// });

