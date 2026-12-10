{{-- Site footer: a slim wine-dark band with brand, a short quote, links and quick actions.
     Kept short on purpose: on a phone the bottom bar already carries the main places. --}}
<footer {{ $attributes->class(['relative mt-8 px-3 pb-3 sm:mt-14 sm:px-6 sm:pb-5 lg:px-8']) }}>
    <div class="relative mx-auto max-w-[68rem] overflow-hidden rounded-[1.6rem] bg-[linear-gradient(135deg,#2a0d15_0%,#4A1220_45%,#6D1A2B_100%)] text-[#F4E9E2] shadow-[0_24px_60px_-40px_rgba(26,15,18,0.9)]">
        <div class="pointer-events-none absolute -right-24 -top-24 h-60 w-60 rounded-full bg-[#B8893B]/15 blur-3xl" aria-hidden="true"></div>
        <span class="pointer-events-none absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-gold/60 to-transparent" aria-hidden="true"></span>

        <div class="relative grid gap-4 px-5 py-5 sm:gap-5 sm:px-8 sm:py-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1.6fr)_auto] lg:items-start lg:gap-10">
            <div class="flex items-start justify-center gap-4 text-center sm:justify-between sm:text-left lg:block">
                <div class="flex min-w-0 flex-col items-center sm:block">
                    <x-logo variant="full" tone="light" size="md" />
                    @php $footerQuote = \App\Support\ReadingQuotes::random(); @endphp
                    <blockquote class="mt-3 max-w-[17rem] font-serif text-[0.9rem] italic leading-snug sm:mt-2.5 sm:max-w-xs text-[#FFF8EF]/90 sm:text-base">“{{ $footerQuote['text'] }}” <span class="mt-1 block whitespace-nowrap font-hand text-base not-italic text-[#F2C38B] sm:mt-0 sm:inline">— {{ $footerQuote['author'] }}</span></blockquote>
                </div>
            </div>

            @auth
                @php
                    $footerColumns = [
                        __('Explore') => [
                            ['Search books', route('books.index')],
                            ['Reading feed', route('feed.index')],
                            ['Quote wall', route('quotes.index')],
                            ['Book clubs', route('clubs.index')],
                            ['Buddy reads', route('buddy.index')],
                            ['Find readers', route('users.index')],
                        ],
                        __('Your shelf') => [
                            [__('My shelf'), route('users.show', auth()->user()->username)],
                            [__(':year in books', ['year' => now()->year]), route('year.show', auth()->user()->username)],
                            ['Import books', route('import.show')],
                            ['Settings', route('profile.edit')],
                        ],
                    ];
                @endphp
            @else
                @php
                    $footerColumns = [
                        __('Explore') => [
                            ['What’s inside', route('home') . '#features'],
                            ['Join Bookworm', route('register')],
                            ['Log in', route('login')],
                        ],
                        __('Your shelf') => [
                            ['Build your shelf', route('register')],
                            ['Keep private notes', route('register')],
                            ['Save favorite quotes', route('register')],
                        ],
                    ];
                @endphp
            @endauth

            <div class="hidden sm:grid sm:grid-cols-2 sm:gap-x-6 sm:gap-y-4">
                @foreach ($footerColumns as $heading => $links)
                    <nav aria-label="{{ $heading }}" class="contents sm:block">
                        <p class="hidden text-[11px] font-semibold uppercase tracking-[0.2em] text-[#F2C38B]/80 sm:block">{{ $heading }}</p>
                        <ul class="contents sm:mt-2 sm:grid sm:grid-cols-2 sm:gap-x-5 sm:gap-y-1">
                            @foreach ($links as [$label, $url])
                                <li><a href="{{ $url }}" class="focus-ring -mx-1 inline-block rounded px-1 py-1 text-sm text-[#F4E9E2]/80 transition hover:text-[#FFF8EF] hover:underline hover:decoration-gold/70 hover:underline-offset-4">{{ __($label) }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>

            <div class="flex flex-wrap justify-center gap-2 sm:justify-start lg:flex-col lg:items-stretch">
                <button type="button" data-theme-toggle aria-pressed="false" aria-label="{{ __('Switch to dark theme') }}" class="focus-ring inline-flex min-h-9 items-center justify-center gap-2 rounded-full bg-white/10 px-3.5 text-[13px] sm:min-h-10 sm:px-4 sm:text-sm font-semibold text-[#FFF8EF] ring-1 ring-inset ring-white/15 transition hover:bg-white/15">
                    <svg class="h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.4 15.2A8.5 8.5 0 0 1 8.8 3.6 8.5 8.5 0 1 0 20.4 15.2Z"/></svg>
                    <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <span class="dark:hidden">{{ __('Dark mode') }}</span><span class="hidden dark:inline">{{ __('Light mode') }}</span>
                </button>
                <a href="#top" class="focus-ring inline-flex min-h-9 items-center justify-center gap-2 rounded-full bg-[#FFF8EF] px-3.5 text-[13px] sm:min-h-10 sm:px-4 sm:text-sm font-semibold text-burgundy-deep transition hover:-translate-y-0.5">
                    <span aria-hidden="true">&uarr;</span> {{ __('Back to top') }}
                </a>
            </div>
        </div>

        <div class="relative flex flex-col items-center gap-1.5 border-t border-white/10 px-5 py-3.5 text-center text-xs text-[#F4E9E2]/60 sm:flex-row sm:text-left sm:items-center sm:justify-between sm:px-8 lg:pr-48">
            <p>&copy; {{ now()->year }} Bookworm<span class="hidden sm:inline"> · {{ __('For the love of stories, and the people who pass them along.') }}</span></p>
            <p class="flex flex-wrap justify-center gap-x-4 gap-y-1 sm:justify-start">
                <a href="{{ route('help.show') }}" class="tap-pad hover:text-[#FFF8EF] hover:underline">{{ __('Help') }}</a>
                <a href="{{ route('privacy') }}" class="tap-pad hover:text-[#FFF8EF] hover:underline">{{ __('Privacy') }}</a>
                <a href="{{ route('terms') }}" class="tap-pad hover:text-[#FFF8EF] hover:underline">{{ __('Terms') }}</a>
                <span>{{ __('Book data from') }} <a href="https://openlibrary.org/" target="_blank" rel="noopener noreferrer" class="underline decoration-white/30 underline-offset-2 hover:text-[#FFF8EF]">{{ __('Open Library') }}</a></span>
            </p>
        </div>
    </div>
</footer>
