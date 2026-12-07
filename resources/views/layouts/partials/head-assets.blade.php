{{-- Shared <head> assets. Fonts are served by Bookworm itself (no third-party font host to wait for). --}}
<script nonce="{{ Vite::cspNonce() }}">
    (() => {
        try {
            const saved = localStorage.getItem('bookworm-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', saved ? saved === 'dark' : prefersDark);
        } catch (e) {}
    })();
</script>
{{-- Text the page scripts write, in the reader's language (resources/js/i18n.js). JSON, so CSP lets it be. --}}
<script type="application/json" id="bw-strings">@json(\App\Support\JsStrings::forLocale())</script>
@vite(['resources/css/app.css', 'resources/css/posts.css', 'resources/css/barnaby.css', 'resources/js/app.js'])
