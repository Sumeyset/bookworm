{{-- Shared look for error pages: friendly, on-brand, and light on dependencies. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4A1220">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Bookworm</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @include('layouts.partials.head-assets')
</head>
<body class="min-h-screen bg-ivory font-sans text-ink antialiased dark:bg-wineblack dark:text-[#F4E9E2]">
    <main class="paper-grain flex min-h-screen items-center justify-center px-5 py-12">
        <section class="error-card bw-card w-full max-w-xl px-7 py-10 text-center sm:px-12 sm:py-12">
            <a href="{{ url('/') }}" aria-label="{{ __('Bookworm home') }}" class="focus-ring mx-auto inline-flex rounded-full">
                <x-barnaby-avatar class="h-20 w-20 drop-shadow-lg" />
            </a>
            <p class="error-card__code" aria-hidden="true">@yield('code')</p>
            <h1 class="font-display text-4xl font-bold leading-tight text-ink dark:text-[#F4E9E2] sm:text-5xl">@yield('heading')</h1>
            <p class="mx-auto mt-3 max-w-md text-base leading-7 text-walnut dark:text-[#d4c2b9]">@yield('message')</p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ url('/') }}" class="btn-primary">{{ __('Back to Bookworm') }}</a>
                    <button type="button" onclick="history.length > 1 ? history.back() : location.assign('/')" class="btn-ghost">{{ __('Go back') }}</button>
                @endif
            </div>
            <p class="mt-8 text-xs text-tan dark:text-[#c7a491]">{{ __('Error') }} @yield('code') · {{ __('If this keeps happening, try again in a few minutes.') }}</p>
        </section>
    </main>
</body>
</html>
