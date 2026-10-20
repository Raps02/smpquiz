import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const isHttps = window.location.protocol === 'https:';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

// Ambil konfigurasi runtime dari server (di-inject via partials/broadcasting-config)
const runtime = window.Laravel?.broadcast || {};
const pusherRuntime = runtime.pusher || {};
const reverbRuntime = runtime.reverb || {};

// Deteksi kunci Pusher atau Reverb (prioritas: runtime Blade > build-time Vite)
const pusherKey = pusherRuntime.key || import.meta.env.VITE_PUSHER_APP_KEY;
const reverbKey = reverbRuntime.key || import.meta.env.VITE_REVERB_APP_KEY;

const driver = runtime.driver || (pusherKey ? 'pusher' : (reverbKey ? 'reverb' : 'pusher'));

if (driver === 'reverb' && reverbKey) {
    const configuredHost = reverbRuntime.host || import.meta.env.VITE_REVERB_HOST;
    const host = (configuredHost && configuredHost !== 'localhost' && configuredHost !== '127.0.0.1')
        ? configuredHost
        : window.location.hostname;
    const port = reverbRuntime.port || import.meta.env.VITE_REVERB_PORT || (isHttps ? 443 : 8080);
    const scheme = reverbRuntime.scheme || import.meta.env.VITE_REVERB_SCHEME || (isHttps ? 'https' : 'http');

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: host,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https' || isHttps,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
        },
    });
    console.log('⚡ [Echo] Terhubung ke Laravel Reverb (' + host + ')');
} else if (pusherKey) {
    const cluster = pusherRuntime.cluster || import.meta.env.VITE_PUSHER_APP_CLUSTER || 'ap1';

    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: pusherKey,
        cluster: cluster,
        forceTLS: true,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
        },
    });
    console.log('⚡ [Echo] Terhubung ke Pusher (cluster: ' + cluster + ')');
} else {
    console.warn('⚠️ [Echo] Kunci Pusher/Reverb belum terdeteksi. Realtime game akan menggunakan fallback polling.');
}
