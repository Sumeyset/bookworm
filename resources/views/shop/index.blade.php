<x-app-layout>
    <x-slot name="title">{{ __('Tree shop · Bookworm') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Spend what you’ve read')" :title="__('Tree shop')" :subtitle="__('Every book you read earns acorns. Spend them on decorations for your shelves — they show on every shelf style, and you can switch them on or off any time.')">
            <x-slot name="actions">
                <span class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-[#fff1d6] px-4 text-sm font-bold text-[#7a4a10] ring-1 ring-inset ring-[#e8c98f] dark:bg-white/10 dark:text-[#f2c38b] dark:ring-white/10 lg:hidden"><span aria-hidden="true">🌰</span> {{ __(':acorns acorns to spend', ['acorns' => number_format($balance)]) }}</span>
                <a href="{{ route('users.show', auth()->user()->username) }}#bookshelf" class="btn-ghost">{{ __('See my shelf') }} &rarr;</a>
            </x-slot>
        </x-page-header>
    </x-slot>


    <div class="page-section grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">

            <div class="shop-grid grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
                @foreach (\App\Support\Acorns::ITEMS as $key => [$name, $emoji, $price, $description, $window])
                    @php
                        $has = $owned->has($key);
                        $on = $has && $owned[$key];
                        $sale = \App\Support\Acorns::onSale($key);
                        $short = max(0, $price - $balance);
                        $proItem = \App\Support\Acorns::isPro($key);
                        $proLocked = $proItem && \App\Support\Pro::locked(auth()->user());
                    @endphp
                    <article class="shop-item {{ $has ? 'is-owned' : '' }} {{ $on ? 'is-on' : '' }}">
                        <div class="shop-item__art" aria-hidden="true">@include('decor.scene', ['item' => $key])</div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-serif text-lg font-semibold text-ink dark:text-[#f4e9e2]">{{ __($name) }}</h2>
                            @if ($proItem)
                                <span class="pro-badge pro-badge--sm shrink-0">{{ __('✦ PRO') }}</span>
                            @elseif ($window && $window !== 'christmas')
                                <span class="shrink-0 rounded-full bg-[#fff1d6] px-2 py-0.5 text-[11px] font-semibold text-[#8a5a12] dark:bg-white/10 dark:text-[#f2c38b]">{{ $sale ? __('Seasonal') : __('Out of season') }}</span>
                            @endif
                        </div>
                        @if ($window === 'christmas')<x-season-countdown class="mt-1 self-start" />@endif
                        <p class="mt-1 flex-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __($description) }}</p>

                        @if ($has && \App\Support\Acorns::packedAway($key))
                            <p class="mt-4 text-sm font-semibold text-tan">{{ __('Yours · packed away until Christmas') }}</p>
                        @elseif ($proLocked)
                            <a href="{{ route('pro.show') }}" class="btn-ghost mt-4 w-full min-h-0 justify-center py-2">{{ $has ? __('Yours · back on with Pro ✦') : __('Unlock with Pro ✦') }}</a>
                        @elseif ($has)
                            <form method="POST" action="{{ route('shop.toggle', $key) }}" class="mt-4">
                                @csrf
                                <button class="shop-toggle" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}">
                                    <span class="shop-toggle__track"><span class="shop-toggle__dot"></span></span>
                                    {{ $on ? __('On your tree') : __('Put away') }}
                                </button>
                            </form>
                        @elseif (! $sale)
                            <p class="mt-4 text-sm font-semibold text-tan">{{ __('Back in season soon · 🌰 :price', ['price' => $price]) }}</p>
                        @else
                            <form method="POST" action="{{ route('shop.buy', $key) }}" class="mt-4">
                                @csrf
                                <button class="btn-primary w-full min-h-0 py-2" @disabled($short > 0)>
                                    {{ $short > 0 ? trans_choice(':count more acorn needed|:count more acorns needed', $short) : __('Buy for 🌰 ') . $price }}
                                </button>
                            </form>
                        @endif
                        @if ($has && $gifts->has($key))
                            <p class="mt-2 text-xs font-semibold text-tan">🎁 {{ __('A gift from :name', ['name' => $gifts[$key]->giver?->name ?? __('a friend')]) }}</p>
                        @endif
                        @if ($sale && $friends->isNotEmpty())
                            <details class="shop-gift mt-3">
                                <summary>{{ __('🎁 Gift to a friend') }}</summary>
                                <form method="POST" action="{{ route('shop.gift', $key) }}" class="mt-2 flex gap-2">
                                    @csrf
                                    <label for="gift-{{ $key }}" class="sr-only">{{ __('Friend') }}</label>
                                    <select id="gift-{{ $key }}" name="friend_id" required class="bw-input min-w-0 flex-1 py-1.5 text-sm">
                                        <option value="">{{ __('Choose a friend…') }}</option>
                                        @foreach ($friends as $friend)
                                            <option value="{{ $friend->id }}">{{ $friend->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn-ghost min-h-0 shrink-0 py-1.5 text-sm" @disabled($balance < $price)>🌰 {{ $price }}</button>
                                </form>
                            </details>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>

        <aside class="space-y-5 lg:sticky lg:top-28 lg:self-start">
            <div class="rounded-3xl bg-gradient-to-br from-[#5a3a1e] via-[#7a4f2a] to-[#a8743c] p-5 text-[#fff8ef] shadow-bookplate">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[#f2d49a]">{{ __('Your acorns') }}</p>
                <p class="mt-1 font-display text-6xl font-bold leading-none">🌰 {{ number_format($balance) }}</p>
                <p class="mt-2 text-sm text-[#f1d9c4]">{{ $streak > 0 ? '🔥 ' . __(':count-day reading streak', ['count' => $streak]) : __('Read today to start a streak.') }}</p>
            </div>

            @if ($packs)
                @include('pro.partials.paddle')
                <div id="acorn-packs" class="bw-card scroll-mt-28 p-5">
                    <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Need a few more acorns?') }}</h2>
                    <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Reading always earns them for free. A pack just gets you there sooner, and helps keep Bookworm running.') }}</p>
                    @if ($bought)
                        <p class="mt-3 rounded-2xl bg-[#7f9a6a]/15 px-3 py-2 text-sm font-semibold text-[#4f6b3f] dark:text-[#b9d3a6]" role="status">{{ __('Thank you! 🌰 Your acorns arrive as soon as the payment goes through (refresh in a minute).') }}</p>
                    @endif
                    <div class="mt-3 space-y-2">
                        @foreach ($packs as $key => $pack)
                            <button type="button" class="acorn-pack" data-paddle-checkout="{{ $pack['price'] }}" data-paddle-success="{{ route('shop.index') }}?bought=1#acorn-packs">
                                <span class="font-semibold">🌰 {{ number_format($pack['acorns']) }}</span>
                                <span class="text-sm font-bold">{{ $pack['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div id="streak-freeze" class="bw-card scroll-mt-28 p-5">
                <div class="flex items-start gap-3">
                    <span class="text-3xl" aria-hidden="true">🧊</span>
                    <div class="min-w-0">
                        <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Streak freeze') }}</h2>
                        <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Covers one day you miss, all by itself, so your streak keeps going. Hold up to :max.', ['max' => \App\Support\Streak::maxFor(auth()->user())]) }}</p>
                    </div>
                </div>
                @php $freezes = (int) auth()->user()->streak_freezes; @endphp
                <p class="mt-3 text-sm font-semibold text-tan">{{ __('You have :count of :max', ['count' => $freezes, 'max' => \App\Support\Streak::maxFor(auth()->user())]) }}</p>
                <form method="POST" action="{{ route('shop.freeze') }}" class="mt-3">
                    @csrf
                    <button class="btn-primary w-full min-h-0 py-2" @disabled($freezes >= \App\Support\Streak::maxFor(auth()->user()) || $balance < \App\Support\Streak::FREEZE_PRICE)>
                        {{ $freezes >= \App\Support\Streak::maxFor(auth()->user()) ? __('You’re all set') : __('Buy for 🌰 ') . \App\Support\Streak::FREEZE_PRICE }}
                    </button>
                </form>
                <a href="{{ route('profile.edit') }}" class="mt-2 block text-center text-xs font-semibold text-tan underline underline-offset-2">{{ __('Streak reminders') }}</a>
            </div>

            <div class="bw-card p-5">
                <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('How to earn') }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-walnut dark:text-[#d4c2b9]">
                    <li class="flex justify-between gap-3"><span>{{ __('📖 Finish a book') }}</span><b>{{ __('50 + up to 50') }}</b></li>
                    <li class="flex justify-between gap-3"><span>{{ __('🔖 Read 10 pages') }}</span><b>1 <span class="font-normal text-tan">{{ __('(30/day)') }}</span></b></li>
                    <li class="flex justify-between gap-3"><span>{{ __('☀️ Read on a day') }}</span><b>5</b></li>
                    <li class="flex justify-between gap-3"><span>{{ __('🔥 Every 7-day streak') }}</span><b>25</b></li>
                    <li class="flex justify-between gap-3"><span>{{ __('✍️ Write a review') }}</span><b>15</b></li>
                    <li class="flex justify-between gap-3"><span>{{ __('🎯 Halfway / full yearly goal') }}</span><b>100 / 250</b></li>
                </ul>
                <p class="mt-3 text-xs text-tan">{{ __('Longer books earn more (1 extra per 20 pages). Each book pays once, up to 3 finished books a day. Imported books don’t count.') }}</p>
            </div>

            <div class="bw-card p-5">
                <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Recent acorns') }}</h2>
                @forelse ($history as $event)
                    <p class="mt-2 flex items-baseline justify-between gap-3 text-sm">
                        <span class="min-w-0 truncate text-walnut dark:text-[#d4c2b9]">{{ ucfirst($event->note ?? $event->reason) }}</span>
                        <b class="shrink-0 {{ $event->amount < 0 ? 'text-tan' : 'text-[#4f7a46] dark:text-[#9fd3a8]' }}">{{ $event->amount > 0 ? '+' : '' }}{{ $event->amount }}</b>
                    </p>
                @empty
                    <p class="mt-2 text-sm text-tan">{{ __('Nothing yet — move your bookmark or finish a book!') }}</p>
                @endforelse
            </div>
        </aside>
    </div>
</x-app-layout>
