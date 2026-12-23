@php($user = auth()->user())
@php($freeBarnaby = (int) config('barnaby.per_day'))
@php($quota = \App\Support\Storage\Quota::class)
<x-app-layout>
    <x-slot name="title">{{ __('Bookworm Pro') }}</x-slot>
    @if ($provider === 'paddle' && (! $pro || $gifts))
        @include('pro.partials.paddle')
    @endif

    <div class="page-section space-y-8">
        <section class="pro-hero">
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-[#F2C38B]">{{ __('✦ Bookworm Pro') }}</p>
            <h1 class="mt-2 font-display text-5xl font-bold leading-none sm:text-7xl">{{ __('More of the good stuff') }}</h1>
            <p class="mx-auto mt-4 max-w-xl text-[#F1D9C4]">{{ __('Pro keeps Bookworm running for everyone — and gives you deeper insights, more Barnaby and room for your own books.') }}</p>
            <p class="mx-auto mt-3 inline-flex rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold">{{ __('🚫 No pop-ups, no tracking ads. Ever. Not on Pro, not on free.') }}</p>
            @if ($gifted)
                <p class="mx-auto mt-6 max-w-md rounded-2xl bg-white/10 px-4 py-3 font-semibold">{{ __('🎁 Thank you! Your gift is on its way — your friend will get a notification as soon as the payment goes through.') }}</p>
            @endif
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
                        <p class="mt-2 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Until') }} <b>{{ \App\Support\Pro::until($user)->translatedFormat('j F Y') }}</b>{{ __('. Nothing renews automatically.') }}</p>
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

        {{-- Gift Pro to a friend --}}
        @if ($gifts)
            <section class="bw-card mx-auto max-w-3xl p-6" aria-labelledby="gift-title">
                <div class="flex items-start gap-3">
                    <span class="text-3xl" aria-hidden="true">🎁</span>
                    <div class="min-w-0 flex-1">
                        <h2 id="gift-title" class="font-serif text-2xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Gift Pro to a friend') }}</h2>
                        <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('A one-time gift: nothing renews, and it adds to any Pro they already have. They get a notification from you straight away.') }}</p>
                        @if ($friends->isEmpty())
                            <p class="mt-3 text-sm text-tan">{{ __('Follow a friend first, then you can gift them Pro from here.') }}</p>
                        @else
                            <label for="gift-friend" class="mt-4 block text-sm font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Who is it for?') }}</label>
                            <select id="gift-friend" required class="bw-input mt-1 w-full sm:max-w-xs">
                                <option value="">{{ __('Choose a friend…') }}</option>
                                @foreach ($friends as $friend)
                                    <option value="{{ $friend->id }}">{{ $friend->name }} ({{ '@' . $friend->username }})</option>
                                @endforeach
                            </select>
                            <div class="mt-4 flex flex-wrap gap-3">
                                @foreach ($gifts as $key => $gift)
                                    <button type="button" class="{{ $key === 'year' ? 'btn-primary' : 'btn-ghost' }}" data-paddle-checkout="{{ $gift['price'] }}" data-paddle-gift="gift-friend" data-paddle-success="{{ route('pro.show') }}?gifted=1">
                                        {{ $gift['months'] >= 12 ? __('Gift a year · :price', ['price' => $gift['label']]) : __('Gift a month · :price', ['price' => $gift['label']]) }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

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
                            [__('No pop-ups, no tracking ads'), '✓', '✓'],
                            [__('Sponsored book picks in the feed'), __('Now and then, labelled'), __('None')],
                            [__('Reading insights: pace, habits, authors, ratings, year vs year'), __('A preview'), __('✓ Full')],
                            [__('Questions to Barnaby a day'), $freeBarnaby, \App\Support\Pro::BARNABY_PER_DAY],
                            [__('Barnaby’s “Where was I?” recaps and “Who is this?”'), '—', '✓'],
                            [__('Pro shelf style and Pro tree decorations'), '—', '✓'],
                            [__('Extra quote card designs'), '—', '✓'],
                            [__('Storage for your own PDFs & EPUBs'), $quota::label(false), $quota::label(true)],
                            [__('Streak freezes you can hold'), \App\Support\Streak::MAX_FREEZES, \App\Support\Pro::FREEZES],
                            [__('Acorns for reading'), '1×', '1.25×'],
                            [__('Pro badge on your profile and posts'), '—', '✦'],
                        ] as [$feature, $free, $proValue])
                            <tr><th scope="row">{{ $feature }}</th><td>{{ $free }}</td><td>{{ $proValue }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

</x-app-layout>
