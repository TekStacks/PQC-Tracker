{{-- Before first paint, so the page never flashes the wrong theme: the saved theme on <html> wins, then this browser's choice, then the device. --}}
<script nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
    (() => {
        const root = document.documentElement;
        const theme = root.dataset.theme || localStorage.getItem('theme') || 'device';
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const paint = () => {
            const dark = theme === 'dark' || (theme !== 'light' && media.matches);
            root.classList.toggle('dark', dark);
            root.style.colorScheme = dark ? 'dark' : 'light';
        };

        paint();

        if (theme !== 'light' && theme !== 'dark') {
            media.addEventListener('change', paint);
            window.themeDeviceListener = paint;
        }
    })();
</script>
