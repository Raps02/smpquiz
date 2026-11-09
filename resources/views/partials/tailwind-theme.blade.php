{{-- Konfigurasi Tailwind (CDN) bersama: token warna mengikuti variabel CSS di partials.design-system (terang/gelap). Muat SETELAH <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}">. --}}
<script>
    (function () {
        var v = function (name) { return 'rgb(var(' + name + ') / <alpha-value>)'; };
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Figtree', 'system-ui', 'sans-serif'],
                        mono: ['Figtree', 'system-ui', 'sans-serif'],
                        display: ['Bricolage Grotesque', 'Figtree', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        paper: v('--c-paper'),
                        sheet: { DEFAULT: v('--c-sheet'), muted: v('--c-sheet-muted') },
                        line: { DEFAULT: v('--c-line'), strong: v('--c-line-strong') },
                        ink: { DEFAULT: v('--c-ink'), 2: v('--c-ink-2'), 3: v('--c-ink-3') },
                        school: { DEFAULT: v('--c-green'), hover: v('--c-green-hover'), tint: v('--c-green-tint'), on: v('--c-on-green'), solid: v('--c-green-solid') },
                        marker: { DEFAULT: v('--c-marker'), tint: v('--c-marker-tint') },
                        danger: { DEFAULT: v('--c-danger'), tint: v('--c-danger-tint') },
                        // Kompatibilitas kelas lama "brand-*" (halaman yang belum diredesain)
                        brand: {
                            emerald: v('--c-green'),
                            emeraldHover: v('--c-green-hover'),
                            emeraldDark: v('--c-green-hover'),
                            yellow: v('--c-marker'),
                            yellowHover: v('--c-marker'),
                            dark: v('--c-ink'),
                            surface: v('--c-paper')
                        }
                    }
                }
            }
        };
    })();
</script>
