@php($user = auth()->user())
@php($freeBarnaby = (int) config('barnaby.per_day'))
@php($quota = \App\Support\Storage\Quota::class)
<x-app-layout>
    <x-slot name="title">{{ __('Bookworm Pro') }}</x-slot>
    @if ($provider === 'paddle' && ! $pro)
        @push('scripts')
            <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
        @endpush
    @endif

    <div class="page-section space-y-8">
        <section class="pro-hero">
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-[#F2C38B]">{{ __('✦ Bookworm Pro') }}</p>
            <h1 class="mt-2 font-display text-5xl font-bold leading-none sm:text-7xl">{{ __('More of the good stuff') }}</h1>
            <p class="mx-auto mt-4 max-w-xl text-[#F1D9C4]">{{ __('Pro keeps Bookworm running for everyone — and gives you deeper insights, more Barnaby and room for your own books.') }}</p>
            <p class="mx-auto mt-3 inline-flex rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold">{{ __('🚫 No ads. Ever. Not on Pro, not on free.') }}</p>
            @if ($welcome && $pro)
                <p class="mx-auto mt-6 max-w-md rounded-2xl bg-white/10 px-4 py-3 font-semibold">{{ __('Welcome to Pro! Thank you for supporting Bookworm. 💛') }}</p>
            @endif
        </section>

        @if (session('status'))
            <p class="mx-auto max-w-xl rounded-2xl bg-[#7f9a6a]/15 px-4 py-3 text-center text-sm font-semibold text-[#4f6b3f] dark:text-[#b9d3a6]" role="status">{{ session('status') }}</p>
        @endif
        @error('pro')
            <p class="mx-auto max-w-xl rounded-2xl bg-red-50 px-4 py-3 text-center text-sm font-semibold text-red-800 dark:bg-red-950/30 dark:text-red-200" role="alert">{{ $message }}</p>
        @enderror

        {{-- Your plan / choose a plan --}}
        <section class="mx-auto max-w-3xl" aria-labelledby="plan-title">
            @if ($pro)
                <div class="bw-card p-6 text-center">
                    <h2 id="plan-title" class="font-serif text-2xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('You’re Pro ✦') }}</h2>
                    @if ($user->pro_cancels_at)
                        <p class="mt-2 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Cancelled — you keep Pro until') }} <b>{{ $user->pro_cancels_at->translatedFormat('j F Y') }}</b>{{ __('. You won’t be charged again.') }}</p>
                    @elseif ($subscribed)
                        <p class="mt-2 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Renews on') }} <b>{{ $user->pro_until->translatedFormat('j F Y') }}</b>{{ __('. Cancel any time — you keep Pro until then.') }}</p>
                    @else
                        <p class="mt-2 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Until') }} <b>{{ $user->pro_until->translatedFormat('j F Y') }}</b>{{ __('. Nothing renews automatically.') }}</p>
                    @endif
                    @if ($subscribed)
                        <div class="mt-4 flex flex-wrap justify-center gap-3">
                            <form method="POST" action="{{ route('pro.portal') }}">@csrf<button class="btn-ghost">{{ __('Payment method & receipts') }}</button></form>
                            @if ($user->pro_cancels_at)
                                <form method="POST" action="{{ route('pro.resume') }}">@csrf<button class="btn-primary">{{ __('Keep my Pro') }}</button></form>
                            @else
                                <form method="POST" action="{{ route('pro.cancel') }}" data-confirm="Cancel Pro? You keep it until {{ $user->pro_until->translatedFormat('j F Y') }} and won’t be charged again.">@csrf<button class="btn-ghost !text-red-700 dark:!text-red-300">{{ __('Cancel subscription') }}</button></form>
                            @endif
                        </div>
                    @endif
                </div>
            @elseif ($configured)
                <h2 id="plan-title" class="sr-only">{{ __('Choose your plan') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (array_filter(['monthly' => __('Monthly'), 'yearly' => $hasYearly ? __('Yearly') : null]) as $plan => $label)
                        <div class="pro-plan {{ $plan === 'yearly' ? 'pro-plan--best' : '' }}">
                            @if ($plan === 'yearly')<span class="pro-plan__tag">{{ __('Best value') }}</span>@endif
                            <p class="pro-plan__name">{{ $label }}</p>
                            <p class="pro-plan__price">{{ $prices[$plan] }}</p>
                            @if ($prices['trial_days'] > 0)<p class="pro-plan__trial">{{ $plan === 'yearly' ? __(':days days free, then billed yearly', ['days' => $prices['trial_days']]) : __(':days days free, then billed monthly', ['days' => $prices['trial_days']]) }}</p>@endif
                            @if ($provider === 'paddle')
                                <button type="button" class="btn-primary mt-4 w-full" data-paddle-checkout="{{ \App\Support\Pro::paddlePrice($plan) }}">{{ $prices['trial_days'] > 0 ? __('Start free trial') : __('Start Pro') }}</button>
                            @else
                                <form method="POST" action="{{ route('pro.checkout') }}" class="mt-4">@csrf<input type="hidden" name="plan" value="{{ $plan }}"><button class="btn-primary w-full">{{ $prices['trial_days'] > 0 ? __('Start free trial') : __('Start Pro') }}</button></form>
                            @endif
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-center text-xs text-tan">
                    {{ __('Secure payment by :provider.', ['provider' => $provider === 'paddle' ? __('Paddle (our reseller, who also handles tax and receipts)') : 'Stripe']) }}
                    {{ __('Cancel in one click here — you keep Pro until the end of what you paid, and nothing more is charged.') }}
                </p>
            @else
                <div class="bw-card p-6 text-center">
                    <h2 id="plan-title" class="font-serif text-2xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Coming soon') }}</h2>
                    <p class="mt-1 text-sm text-tan">{{ __('Payments aren’t switched on yet.') }}</p>
                </div>
            @endif
        </section>

        {{-- Free vs Pro --}}
        <section class="bw-card mx-auto max-w-3xl overflow-hidden" aria-labelledby="compare-title">
            <h2 id="compare-title" class="px-6 pt-6 font-serif text-2xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Free vs Pro') }}</h2>
            <div class="overflow-x-auto px-2 pb-4 sm:px-4">
                <table class="pro-compare">
                    <thead><tr><th scope="col"><span class="sr-only">{{ __('Feature') }}</span></th><th scope="col">{{ __('Free') }}</th><th scope="col">{{ __('Pro ✦') }}</th></tr></thead>
                    <tbody>
                        @foreach ([
                            [__('Shelves, rooms, decorations, reading tracker, reader'), '✓', '✓'],
                            [__('Clubs, buddy reads, reading rooms, messages'), '✓', '✓'],
                            [__('Import and download all your data'), '✓', '✓'],
                            [__('No ads'), '✓', '✓'],
                            [__('Reading insights: pace, habits, authors, ratings, year vs year'), __('A preview'), __('✓ Full')],
                            [__('Questions to Barnaby a day'), $freeBarnaby, \App\Support\Pro::BARNABY_PER_DAY],
                            [__('Storage for your own PDFs & EPUBs'), $quota::label(false), $quota::label(true)],
                            [__('Streak freezes you can hold'), \App\Support\Streak::MAX_FREEZES, \App\Support\Pro::FREEZES],
                            [__('Acorns for reading'), '1×', '1.25×'],
                            [__('Pro badge on your profile'), '—', '✦'],
                        ] as [$feature, $free, $proValue])
                            <tr><th scope="row">{{ $feature }}</th><td>{{ $free }}</td><td>{{ $proValue }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @if ($provider === 'paddle' && ! $pro)
        <script nonce="{{ Vite::cspNonce() }}">
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Paddle) return;
                @if (config('services.paddle.environment') !== 'production') Paddle.Environment.set('sandbox'); @endif
                Paddle.Initialize({ token: @js(config('services.paddle.client_token')) });
                document.querySelectorAll('[data-paddle-checkout]').forEach((button) => button.addEventListener('click', () => {
                    Paddle.Checkout.open({
                        items: [{ priceId: button.dataset.paddleCheckout, quantity: 1 }],
                        customer: { email: @js($user->email) },
                        customData: { user_id: @js((string) $user->id) },
                        settings: { successUrl: @js(route('pro.show') . '?welcome=1'), displayMode: 'overlay', theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
                    });
                }));
            });
        </script>
    @endif
</x-app-layout>
