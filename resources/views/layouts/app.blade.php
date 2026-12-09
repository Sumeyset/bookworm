<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if (\App\Support\Season::isChristmas()) data-festive="christmas" @endif class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @auth<meta name="user-timezone" content="{{ auth()->user()->timezone }}" data-save-url="{{ route('settings.timezone') }}">@endauth
        <meta name="theme-color" content="#4A1220">

        <title>{{ $title ?? __('Bookworm — a home for readers') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Bookworm">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

        @include('layouts.partials.meta')
        @include('layouts.partials.head-assets')
        {{-- Instant pages: browsers that support it fetch a page when you hover or press a link. --}}
        <script type="speculationrules" nonce="{{ Vite::cspNonce() }}">
            {"prefetch": [{"where": {"and": [
                {"href_matches": "/*"},
                {"not": {"href_matches": ["/logout", "/notifications/*", "/messages/to/*", "/import/*", "/books/*/pdfs/*/file", "/messages/attachments/*", "/*\\?*"]}},
                {"not": {"selector_matches": "[data-no-prefetch], [download], [target=_blank]"}}
            ]}, "eagerness": "moderate"}]}
        </script>
        @stack('scripts')
    </head>
    <body id="top" class="bg-ivory font-sans text-ink antialiased selection:bg-burgundy/20 dark:bg-wineblack dark:text-[#f4e9e2]">
        <a href="#main" class="skip-link">{{ __('Skip to main content') }}</a>
        <div class="paper-grain flex min-h-screen flex-col bg-ivory dark:bg-wineblack">
            {{-- soft page glow behind the header --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[28rem] bg-[radial-gradient(60rem_22rem_at_15%_-10%,rgba(109,26,43,0.10),transparent_70%),radial-gradient(40rem_20rem_at_95%_0%,rgba(184,137,59,0.12),transparent_70%)] dark:bg-[radial-gradient(60rem_22rem_at_15%_-10%,rgba(163,50,74,0.18),transparent_70%)]" aria-hidden="true"></div>

            @include('layouts.navigation')
            @include('layouts.partials.festive')

            @isset($header)
                <header class="page-shell relative pt-6 sm:pt-14">
                    {{ $header }}
                    <div class="mt-5 h-px bg-gradient-to-r from-gold/50 via-warmborder to-transparent sm:mt-8 dark:from-gold/40 dark:via-[#4B3035]" aria-hidden="true"></div>
                </header>
            @endisset

            <main id="main" tabindex="-1" class="relative flex-1 focus:outline-none">
                {{ $slot }}
            </main>

            <x-site-footer class="mb-24 md:mb-0" />

            @auth
                @include('layouts.partials.report-dialog')
            @endauth

            @php
                $statusMessages = [
                    'profile-updated' => __('Your profile has been saved.'),
                    'password-updated' => __('Your password has been updated.'),
                    'verification-link-sent' => __('A new verification link is on its way.'),
                ];
                $status = session('status');
            @endphp
            @if ($status)
                <span data-flash="{{ $statusMessages[$status] ?? $status }}" hidden></span>
            @endif
            @if ($errors->any())
                <span data-flash="{{ $errors->first() }}" data-tone="error" hidden></span>
            @endif
            @foreach (session()->pull('acorn_toasts', []) as $acornToast)
                <span data-flash="{{ $acornToast }}" hidden></span>
            @endforeach

            @auth
                @php
                    $mobileNav = [
                        ['label' => __('Books'), 'url' => route('books.index'), 'active' => request()->routeIs('books.*'), 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 4.75A2.75 2.75 0 0 1 7.75 2H20v17H7.75A2.75 2.75 0 0 0 5 21.75v-17Z"/><path stroke-linecap="round" d="M5 18.5A2.5 2.5 0 0 1 7.5 16H20"/>'],
                        ['label' => __('My shelf'), 'url' => route('users.show', Auth::user()->username), 'active' => request()->routeIs('users.show') && Auth::user()->username === request()->route('user')?->username, 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-7m0 0c-3.9 0-7-2.7-7-6.2C5 4.6 8.1 2 12 2s7 2.6 7 5.8c0 3.5-3.1 6.2-7 6.2Zm0 0-3-3m3 3 3-3"/>'],
                        ['label' => __('Feed'), 'url' => route('feed.index'), 'active' => request()->routeIs('feed.*'), 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 5.5h14M5 12h10M5 18.5h7"/><circle cx="18" cy="17" r="3"/>'],
                        ['label' => __('Readers'), 'url' => route('users.index'), 'active' => request()->routeIs('users.index'), 'icon' => '<circle cx="9" cy="8" r="3.2"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 19a5.5 5.5 0 0 1 11 0m2-8.5a3 3 0 1 0 0-6m1 9a5 5 0 0 1 3 4.5"/>'],
                    ];
                @endphp
                @php $barnabyTab = ! request()->routeIs('messages.*'); @endphp
                <nav class="fixed inset-x-3 bottom-3 z-40 grid {{ $barnabyTab ? 'grid-cols-5' : 'grid-cols-4' }} rounded-2xl border border-warmborder/80 bg-paper/90 p-1.5 shadow-[0_18px_40px_-18px_rgba(26,15,18,0.6)] backdrop-blur-md dark:border-[#4B3035] dark:bg-raised/90 md:hidden" aria-label="{{ __('Mobile navigation') }}">
                    @foreach ($mobileNav as $item)
                        @if ($barnabyTab && $loop->index === 2)
                            {{-- Barnaby sits in the middle of the bar on phones instead of floating over the page. --}}
                            <button type="button" data-barnaby-tab class="bw-tab-barnaby focus-ring flex flex-col items-center gap-0.5 rounded-xl pb-1.5 text-[11px] font-semibold text-burgundy dark:text-[#f0a8b4]" aria-label="{{ __('Ask Barnaby, your reading worm') }}">
                                <span class="bw-tab-barnaby__ring"><x-barnaby-avatar class="h-9 w-9" /></span>
                                Barnaby
                            </button>
                        @endif
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $item['active'] ? 'bg-burgundy text-[#FFF8EF] dark:bg-burgundy-dark' : 'text-tan dark:text-[#c7a491]' }} focus-ring flex flex-col items-center gap-0.5 rounded-xl py-1.5 text-[11px] font-semibold transition">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">{!! $item['icon'] !!}</svg>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                @unless (request()->routeIs('messages.*'))
                    <x-barnaby />
                @endunless
            @endauth
        </div>
    </body>
</html>
