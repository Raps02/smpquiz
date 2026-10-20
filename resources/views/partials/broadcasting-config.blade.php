<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
    window.Laravel = window.Laravel || {};
    window.Laravel.csrfToken = "{{ csrf_token() }}";
    window.Laravel.broadcast = {
        driver: "{{ config('broadcasting.default') }}",
        pusher: {
            key: "{{ config('broadcasting.connections.pusher.key') }}",
            cluster: "{{ config('broadcasting.connections.pusher.options.cluster', 'ap1') }}",
            host: "{{ config('broadcasting.connections.pusher.options.host') }}",
            port: {{ (int) (config('broadcasting.connections.pusher.options.port') ?: 443) }},
            scheme: "{{ config('broadcasting.connections.pusher.options.scheme', 'https') }}"
        },
        reverb: {
            key: "{{ config('broadcasting.connections.reverb.key') }}",
            host: "{{ config('broadcasting.connections.reverb.options.host') ?: request()->getHost() }}",
            port: {{ (int) (config('broadcasting.connections.reverb.options.port') ?: (request()->isSecure() ? 443 : 8080)) }},
            scheme: "{{ config('broadcasting.connections.reverb.options.scheme') ?: (request()->isSecure() ? 'https' : 'http') }}"
        }
    };
</script>

