<x-app-layout>
    <x-slot name="title">{{ __('Reading feed · Bookworm') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Notes from your reading circle')" :title="__('Reading feed')" :subtitle="__('Photos, thoughts and quotes from your reading circle. What friends start, finish and rate shows up in your notifications.')" />
    </x-slot>

    <div class="page-section grid justify-center gap-8 lg:grid-cols-[minmax(0,30rem)_20rem]">
        <div class="mx-auto w-full min-w-0 max-w-[30rem] space-y-5">
            {{-- Create a post --}}
            <section id="composer" class="bw-card scroll-mt-28 p-4" aria-label="{{ __('Create a post') }}">
                <div class="flex items-center gap-3">
                    <x-avatar :src="auth()->user()->profile_photo_url" :name="auth()->user()->name" size="sm" />
                    <button type="button" data-open-composer="thought" class="focus-ring min-h-11 flex-1 rounded-full border border-warmborder bg-parchment/40 px-4 text-left text-sm text-tan transition hover:border-burgundy/40 dark:border-[#4B3035] dark:bg-white/5">
                        {{ __('What are you reading, :name?', ['name' => Str::before(auth()->user()->name, ' ')]) }}
                    </button>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-1">
                    <button type="button" data-open-composer="photo" class="focus-ring flex min-h-11 items-center justify-center gap-2 rounded-2xl text-sm font-semibold text-walnut transition hover:bg-parchment dark:text-[#e3d3ca] dark:hover:bg-white/5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-br from-[#f58f7c] via-[#c2547a] to-[#6c3b85] text-white" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8.5" cy="9" r="1.6"/><path d="m21 15-4.5-4.5L6 21"/></svg>
                        </span>
                        {{ __('Photo') }}
                    </button>
                    <button type="button" data-open-composer="quote" class="focus-ring flex min-h-11 items-center justify-center gap-2 rounded-2xl text-sm font-semibold text-walnut transition hover:bg-parchment dark:text-[#e3d3ca] dark:hover:bg-white/5">
                        <span class="flex h-7 w-6 items-center justify-center rounded-md bg-gradient-to-br from-[#4A1220] to-[#8B2A3D] font-serif text-lg leading-none text-[#FFF8EF]" aria-hidden="true">“</span>
                        {{ __('Quote') }}
                    </button>
                    <button type="button" data-open-composer="thought" class="focus-ring flex min-h-11 items-center justify-center gap-2 rounded-2xl text-sm font-semibold text-walnut transition hover:bg-parchment dark:text-[#e3d3ca] dark:hover:bg-white/5">
                        <span class="flex h-7 w-6 items-center justify-center rounded-md bg-gradient-to-br from-[#ffcf9f] via-[#f58f7c] to-[#6c3b85] text-xs text-white" aria-hidden="true">{{ __('Aa') }}</span>
                        {{ __('Thought') }}
                    </button>
                </div>
            </section>

            @include('feed.partials.composer')

            {{-- Scope tabs --}}
            <nav class="flex items-center gap-2" aria-label="{{ __('Feed filter') }}">
                @foreach (['everyone' => __('Everyone'), 'following' => __('Following')] as $key => $label)
                    <a href="{{ route('feed.index', array_filter(['scope' => $key === 'following' ? 'following' : null, 'kind' => $kind !== 'all' ? $kind : null])) }}" @if ($scope === $key) aria-current="page" @endif
                       class="{{ $scope === $key ? 'border-burgundy bg-burgundy text-[#FFF8EF] dark:border-burgundy-dark dark:bg-burgundy-dark' : 'border-warmborder text-walnut hover:border-burgundy/40 dark:border-[#4B3035] dark:text-[#e3d3ca]' }} focus-ring rounded-full border px-4 py-2 text-sm font-semibold transition">{{ $label }}</a>
                @endforeach
                <span class="mx-1 h-6 w-px bg-warmborder dark:bg-[#4B3035]" aria-hidden="true"></span>
                <label for="feed-kind" class="sr-only">{{ __('Show') }}</label>
                <select id="feed-kind" class="bw-input min-h-0 w-auto py-2 text-sm" data-navigate>
                    @foreach (['all' => __('Everything'), 'books' => __('📚 About books'), 'quotes' => __('❝ Quotes')] as $key => $label)
                        <option value="{{ route('feed.index', array_filter(['scope' => $scope === 'following' ? 'following' : null, 'kind' => $key !== 'all' ? $key : null])) }}" @selected($kind === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </nav>
            @if ($mutedCount)
                <p class="-mt-3 text-xs text-tan">🔇 {{ trans_choice('Hiding posts with your :count muted word|Hiding posts with your :count muted words', $mutedCount) }} · <a href="{{ route('profile.edit') }}#muted_words" class="underline">{{ __('Edit') }}</a></p>
            @endif

            @forelse ($items as $item)
                @include('feed.partials.card', ['item' => $item])
            @empty
                <x-empty-state :title="__('Your reading circle is quiet')" :message="__('Write the first post above, or follow a few readers to see their reviews and quotes here.')">
                    <a href="{{ route('users.index') }}" class="btn-primary">{{ __('Find readers') }}</a>
                </x-empty-state>
            @endforelse

            @if ($nextBefore)
                <div class="text-center">
                    <a href="{{ route('feed.index', array_filter(['scope' => $scope === 'following' ? 'following' : null, 'kind' => $kind !== 'all' ? $kind : null, 'before' => $nextBefore])) }}" class="btn-ghost">{{ __('Load older posts') }}</a>
                </div>
            @endif
        </div>

        <aside class="space-y-5 lg:sticky lg:top-28 lg:self-start">
            @include('feed.partials.sponsored')
            <div class="bw-card p-5" data-weekly-pick="{{ route('barnaby.weekly') }}" hidden>
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-tan"><x-barnaby-avatar class="h-6 w-6" /> {{ __('Barnaby’s pick this week') }}</p>
                <a data-weekly-link class="mt-3 flex gap-3">
                    <img data-weekly-cover alt="" class="w-16 shrink-0 rounded-md object-cover shadow-md" style="aspect-ratio: 2 / 3" hidden>
                    <span class="min-w-0">
                        <span data-weekly-title class="block font-serif text-lg font-semibold leading-tight text-ink dark:text-[#F4E9E2]"></span>
                        <span data-weekly-author class="block text-xs text-tan"></span>
                        <span data-weekly-why class="mt-2 block text-sm text-walnut dark:text-[#d4c2b9]"></span>
                    </span>
                </a>
            </div>
            <div class="bw-card p-5">
                <p class="eyebrow">{{ __('Your circle') }}</p>
                <h2 class="mt-1 font-serif text-2xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Readers you follow') }}</h2>
                @if ($following->isEmpty())
                    <p class="mt-3 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">{{ __('You’re not following anyone yet.') }}</p>
                @else
                    <ul class="mt-4 space-y-1">
                        @foreach ($following as $reader)
                            <li>
                                <a href="{{ route('users.show', $reader->username) }}" class="focus-ring flex items-center gap-3 rounded-2xl p-2 transition hover:bg-parchment/70 dark:hover:bg-white/5">
                                    <x-avatar :src="$reader->profile_photo_url" :name="$reader->name" size="sm" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ $reader->name }}</span>
                                        <span class="block text-xs text-tan">{{ trans_choice(':count review|:count reviews', $reader->reviews_count) }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('users.index') }}" class="btn-ghost mt-4 w-full">{{ __('Find more readers') }}</a>
            </div>
            <a href="{{ route('quotes.index') }}" class="group block rounded-3xl bg-gradient-to-br from-[#4A1220] to-[#8B2A3D] p-5 text-[#FFF8EF] shadow-bookplate transition hover:-translate-y-0.5">
                <p class="font-display text-3xl font-bold">{{ __('The quote wall') }}</p>
                <p class="mt-1 text-sm text-[#F1D9C4]/85">{{ __('Every line readers have kept and shared, in one place.') }}</p>
                <span class="mt-4 inline-flex rounded-full bg-white/15 px-4 py-2 text-sm font-semibold backdrop-blur transition group-hover:bg-white/25">{{ __('Browse quotes') }} &rarr;</span>
            </a>
        </aside>
    </div>
</x-app-layout>
