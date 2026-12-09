<x-app-layout>
    <x-slot name="title">{{ $isOwnProfile ? __('My shelf') : __(':name’s shelf', ['name' => $profile->name]) }} · Bookworm</x-slot>

    <div class="page-section space-y-10">
        @include('users.partials.hero')

        @if ($isOwnProfile && in_array((int) now()->format('n'), [12, 1], true))
            @php $storyYear = now()->month === 12 ? now()->year : now()->year - 1; @endphp
            <a href="{{ route('year.show', [$profile->username, $storyYear]) }}#story" class="year-banner">
                <span class="year-banner__emoji" aria-hidden="true">📚</span>
                <span class="min-w-0 flex-1">
                    <span class="year-banner__title">{{ __('Your :story_year in books is ready', ['story_year' => $storyYear]) }}</span>
                    <span class="year-banner__text">{{ __('Tap through your year: books, pages, streaks, favourites and your reading type.') }}</span>
                </span>
                <span class="year-banner__play">{{ __('▶ Play') }}</span>
            </a>
        @endif

        @include('users.partials.post-grid')

        {{-- The living tree --}}
        <section id="bookshelf" aria-labelledby="bookshelf-heading" class="scroll-mt-24">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ $isOwnProfile ? __('Bookshelf · your reading life, all on one shelf') : __('Reader collection') }}</p>
                    <h2 id="bookshelf-heading" class="font-display mt-1 text-4xl text-ink dark:text-[#f4e9e2] font-bold">{{ $isOwnProfile ? __('My bookshelf') : __('Bookshelf by :name', ['name' => $profile->name]) }}</h2>
                </div>
                @if ($isOwnProfile)
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('import.show') }}" class="btn-ghost">{{ __('⬆️ Import books') }}</a>
                        <a href="{{ route('books.index') }}" class="btn-primary">{{ __('+ Add a book') }}</a>
                    </div>
                @endif
            </div>
            @include('profile.partials.tree-bookshelf')
        </section>

        @if ($isOwnProfile)
            @php $goalPercent = min(100, (int) round($readingStats['books_this_year'] / max(1, $readingStats['yearly_goal']) * 100)); @endphp
            <section aria-labelledby="yearly-reading-heading" class="bw-card p-5 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="eyebrow">{{ __('A look back at :y', ['y' => now()->format('Y')]) }}</p>
                        <h2 id="yearly-reading-heading" class="font-display mt-1 text-3xl text-ink dark:text-[#f4e9e2] font-bold">{{ __('Your reading year') }}</h2>
                    </div>
                    @if (count($readingStats['genres']))
                        <a href="{{ route('onboarding.show') }}" class="btn-ghost text-xs">{{ __('Update reading preferences') }}</a>
                    @else
                        <a href="{{ route('onboarding.show') }}" class="btn-ghost text-xs">{{ __('Set preferences') }}</a>
                    @endif
                </div>
                <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    @foreach ([[__('Books finished'), $readingStats['books_this_year']], [__('Currently reading'), $readingStats['currently_reading']], [__('Pages read'), number_format($readingStats['pages_read'])]] as [$label, $value])
                        <div class="rounded-2xl bg-parchment/70 p-4 dark:bg-white/5"><p class="text-xs font-semibold text-tan">{{ $label }}</p><p class="font-display mt-1 text-4xl text-ink dark:text-[#f4e9e2] font-bold">{{ $value }}</p></div>
                    @endforeach
                    <div class="rounded-2xl bg-gradient-to-br from-burgundy to-burgundy-deep p-4 text-[#FFF8EF]">
                        <p class="text-xs font-semibold text-[#F1D9C4]">{{ __('Yearly goal') }}</p>
                        <p class="font-display mt-1 text-4xl font-bold">{{ $readingStats['books_this_year'] }} / {{ $readingStats['yearly_goal'] }}</p>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-label="{{ __('Yearly reading goal') }}" aria-valuemin="0" aria-valuemax="{{ $readingStats['yearly_goal'] }}" aria-valuenow="{{ min($readingStats['books_this_year'], $readingStats['yearly_goal']) }}"><span class="block h-full rounded-full bg-[#F2C38B]" style="width: {{ $goalPercent }}%"></span></div>
                    </div>
                </div>
                @if (count($readingStats['genres']))
                    <p class="mt-5 text-sm text-tan">{{ __('On your mind lately:') }} <span class="font-semibold text-burgundy dark:text-[#E9A2AE]">{{ implode(' · ', $readingStats['genres']) }}</span></p>
                @endif
                <div class="mt-6 border-t border-warmborder pt-5 dark:border-[#4B3035]">
                    <p class="eyebrow">{{ __('Books marked read by month') }}</p>
                    <div class="mt-4 grid h-32 grid-cols-12 items-end gap-1.5 sm:gap-2" aria-label="{{ __('Books read each month') }}">
                        @foreach ($readingStats['monthly_reads'] as $monthIndex => $count)
                            @php $barHeight = $count > 0 ? max(14, min(100, $count * 18)) : 4; @endphp
                            <div class="flex h-full flex-col items-center justify-end gap-1.5" aria-label="{{ trans_choice(':count book|:count books', $count) }} in {{ \Carbon\Carbon::create()->month($monthIndex + 1)->translatedFormat('F') }}">
                                @if ($count)<span class="text-[10px] font-semibold text-burgundy dark:text-[#E9A2AE]">{{ $count }}</span>@endif
                                <span class="w-full rounded-t-lg {{ $count ? 'bg-gradient-to-t from-burgundy to-burgundy-hover dark:from-burgundy-dark dark:to-[#c25670]' : 'bg-warmborder dark:bg-white/10' }}" style="height: {{ $barHeight }}%"></span>
                                <span class="text-[10px] text-tan dark:text-[#c7a491]">{{ \Carbon\Carbon::create()->month($monthIndex + 1)->translatedFormat('M') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- List view with search & filters --}}
        <section id="shelf-list" aria-labelledby="shelf-list-heading" class="scroll-mt-24">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ __('Every book, at a glance') }}</p>
                    <h2 id="shelf-list-heading" class="font-display mt-1 text-3xl text-ink dark:text-[#f4e9e2] font-bold">{{ __('Shelf list') }}</h2>
                </div>
                <span class="text-sm text-tan">{{ trans_choice(':count book|:count books', $bookshelf->total()) }}</span>
            </div>

            @if ($isOwnProfile)
                <div class="bw-card mb-5 p-4 sm:p-5">
                    <form method="GET" action="{{ route('users.show', $profile->username) }}#shelf-list" class="flex flex-col gap-3 sm:flex-row">
                        <label for="shelf-search" class="sr-only">{{ __('Search your bookshelf') }}</label>
                        <input id="shelf-search" name="q" type="search" class="bw-input min-w-0 flex-1" placeholder="{{ __('Find a book on your shelf') }}" value="{{ $shelfQuery }}">
                        <input type="hidden" name="status" value="{{ $shelfStatus }}">
                        <label for="shelf-sort" class="sr-only">{{ __('Sort your bookshelf') }}</label>
                        <select id="shelf-sort" name="sort" class="bw-input text-sm">
                            <option value="recent" @selected($shelfSort === 'recent')>{{ __('Recently updated') }}</option>
                            <option value="added" @selected($shelfSort === 'added')>{{ __('Recently added') }}</option>
                            <option value="title" @selected($shelfSort === 'title')>{{ __('Title A–Z') }}</option>
                        </select>
                        <button type="submit" class="btn-primary">{{ __('Find book') }}</button>
                    </form>
                    <nav class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Filter your bookshelf') }}">
                        @foreach (['' => __('All')] + $shelfStatuses as $key => $label)
                            <a href="{{ route('users.show', array_filter(['user' => $profile->username, 'status' => $key, 'sort' => $shelfSort, 'q' => $shelfQuery])) }}#shelf-list"
                               @if ($shelfStatus === $key) aria-current="page" @endif
                               class="{{ $shelfStatus === $key ? 'border-burgundy bg-burgundy text-[#FFF8EF] dark:border-burgundy-dark dark:bg-burgundy-dark' : 'border-warmborder text-walnut hover:border-burgundy/40 dark:border-[#4B3035] dark:text-[#e3d3ca]' }} focus-ring rounded-full border px-4 py-2 text-sm font-semibold transition">
                                {{ $label }} <span class="opacity-70">{{ $shelfStatusCounts->get($key === '' ? 'all' : $key, 0) }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
            @endif

            @if ($bookshelf->isEmpty())
                @if ($isOwnProfile && ! $profile->shelfItems()->exists())
                    <x-empty-state :title="__('Your shelf is empty')" :message="__('Search for a book you love, or bring your list from another reading app.')" >
                        <div class="flex flex-wrap justify-center gap-3">
                            <a href="{{ route('books.index') }}" class="btn-primary">{{ __('Find a book') }}</a>
                            <a href="{{ route('import.show') }}" class="btn-ghost">{{ __('Import books') }}</a>
                        </div>
                    </x-empty-state>
                @else
                    <x-empty-state :title="$isOwnProfile ? __('No books match') : __('No shared reviews yet')" :message="$isOwnProfile ? __('Try a different search or filter.') : __('Books this reader reviews will appear here.')" />
                @endif
            @else
                {{-- A bookshop-style grid: the cover on top at full width, the words underneath, so nothing gets squeezed on a phone. --}}
                <ul class="grid grid-cols-3 gap-x-3 gap-y-5 sm:gap-x-4 sm:gap-y-6 md:grid-cols-4 lg:grid-cols-5">
                    @foreach ($bookshelf as $item)
                        @php($book = $item->book)
                        <li class="group min-w-0">
                            <a href="{{ route('books.show', $book) }}" class="focus-ring relative block rounded-lg transition group-hover:-translate-y-0.5">
                                @if ($book->cover_url)
                                    <img src="{{ $book->cover_src }}" data-cover-fallback="{{ Str::limit($book->title, 40) }}" alt="{{ __('Cover of :title', ['title' => $book->title]) }}" loading="lazy" decoding="async" width="200" height="300" class="aspect-[2/3] w-full rounded-lg object-cover shadow-[0_12px_24px_-14px_rgba(60,20,30,0.7)]">
                                @else
                                    <span class="flex aspect-[2/3] w-full items-center justify-center rounded-lg bg-gradient-to-br from-burgundy to-burgundy-deep p-3 text-center font-serif text-sm leading-snug text-[#FFF8EF] shadow-[0_12px_24px_-14px_rgba(60,20,30,0.7)]">{{ Str::limit($book->title, 40) }}</span>
                                @endif
                                <span class="absolute bottom-1.5 left-1.5 max-w-[calc(100%-0.75rem)] truncate rounded-full bg-[#FFF8EF]/95 px-1.5 py-0.5 text-[10px] sm:bottom-2 sm:left-2 sm:px-2 sm:text-[11px] font-semibold text-walnut shadow-sm backdrop-blur dark:bg-[#2a1a1e]/90 dark:text-[#e3d3ca]">{{ $shelfStatuses[$item->status] ?? __('On shelf') }}</span>
                            </a>
                            <a href="{{ route('books.show', $book) }}" class="focus-ring mt-2 line-clamp-2 font-serif text-[13px] font-semibold leading-[1.15rem] sm:mt-2.5 sm:text-[15px] sm:leading-5 text-ink hover:text-burgundy dark:text-[#f4e9e2]">{{ $book->title }}</a>
                            <p class="mt-0.5 truncate text-[11px] text-tan sm:text-xs">{{ $book->author_name ?? __('Unknown author') }}</p>
                            @if ($item->rating)
                                <div class="mt-1 origin-left scale-90"><x-star-display :rating="$item->rating" /></div>
                            @endif
                            @if ($item->review_body)
                                <p class="mt-1 line-clamp-2 font-serif text-xs italic text-walnut dark:text-[#d4c2b9]">{{ $item->review_body }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($bookshelf->hasPages())<div class="mt-6">{{ $bookshelf->withQueryString()->fragment('shelf-list')->links() }}</div>@endif
            @endif
        </section>
    </div>
</x-app-layout>
