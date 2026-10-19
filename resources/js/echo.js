import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const isHttps = window.location.protocol === 'https:';
const configuredHost = import.meta.env.VITE_REVERB_HOST;
const host = (configuredHost && configuredHost !== 'localhost' && configuredHost !== '127.0.0.1')
    ? configuredHost
    : window.location.hostname;

const port = import.meta.env.VITE_REVERB_PORT ?? (isHttps ? 443 : 8080);
const scheme = import.meta.env.VITE_REVERB_SCHEME ?? (isHttps ? 'https' : 'http');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: host,
    wsPort: port,
    wssPort: port,
    forceTLS: scheme === 'https' || isHttps,
    enabledTransports: ['ws', 'wss'],
    auth: {
        headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
    },
});
