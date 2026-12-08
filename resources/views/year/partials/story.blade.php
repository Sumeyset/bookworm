{{--
    "Year in Books" story: full-screen slides you tap through, like the
    recaps music apps make. resources/js/year-story.js runs it.
--}}
@php
    [$typeName, $typeEmoji, $typeLine] = $recap['personality'];
    $maxMonth = max(1, $recap['months']->max());
    $novels = round($recap['pages'] / 320, 1);
    $slides = [];
@endphp
<div class="year-story" data-year-story hidden role="dialog" aria-modal="true" aria-label="{{ __(':name’s :year in books', ['name' => $firstName, 'year' => $recap['year']]) }}">
    <div class="year-story__bars" aria-hidden="true"></div>
    <button type="button" class="year-story__close" data-story-close aria-label="{{ __('Close story') }}">✕</button>

    <div class="year-story__track">
        <section class="year-story__slide year-story__slide--wine">
            <p class="year-story__kicker">{{ __('Bookworm · :year', ['year' => $recap['year']]) }}</p>
            <h2 class="year-story__huge">{{ __(':first_name’s year', ['first_name' => $firstName]) }}<br>{{ __('in books') }}</h2>
            <p class="year-story__lead">{{ __('Ready? Tap to turn the page.') }}</p>
        </section>

        <section class="year-story__slide year-story__slide--gold">
            <p class="year-story__kicker">{{ __('You finished') }}</p>
            <p class="year-story__number" data-count-to="{{ $recap['books'] }}">0</p>
            <p class="year-story__lead">{{ trans_choice('book|books', $recap['books']) }}
                @if ($recap['goal']) — {{ $recap['books'] >= $recap['goal'] ? __('goal smashed! 🎉') : __(':percent% of your goal of :goal', ['percent' => min(100, (int) round($recap['books'] / $recap['goal'] * 100)), 'goal' => $recap['goal']]) }}@endif
            </p>
            @if ($recap['covers']->isNotEmpty())
                <div class="year-story__covers" aria-hidden="true">
                    @foreach ($recap['covers']->take(12) as $i => $book)
                        <img src="{{ $book->cover_src }}" alt="" style="--i: {{ $i }}" loading="lazy">
                    @endforeach
                </div>
            @endif
        </section>

        <section class="year-story__slide year-story__slide--forest">
            <p class="year-story__kicker">{{ __('You turned') }}</p>
            <p class="year-story__number" data-count-to="{{ $recap['pages'] }}">0</p>
            <p class="year-story__lead">{{ __('pages') }}{{ $novels >= 1 ? ' — ' . __('about :count average novels', ['count' => rtrim(rtrim(number_format($novels, 1), '0'), '.')]) : '' }}.</p>
            @if ($recap['longest_book'])
                <p class="year-story__small">{{ __('Your longest:') }} <b>{{ $recap['longest_book']->book->title }}</b>{{ ($recap['longest_book']->total_pages ?: $recap['longest_book']->book->page_count) ? ', ' . number_format($recap['longest_book']->total_pages ?: $recap['longest_book']->book->page_count) . ' pages' : '' }}</p>
            @endif
        </section>

        <section class="year-story__slide year-story__slide--night">
            <p class="year-story__kicker">{{ __('You read on') }}</p>
            <p class="year-story__number" data-count-to="{{ $recap['reading_days'] }}">0</p>
            <p class="year-story__lead">{{ trans_choice('day|days', $recap['reading_days']) }}</p>
            @if ($recap['longest_streak'] > 1)
                <p class="year-story__small">{{ __('🔥 Longest streak:') }} <b>{{ __(':longest_streak days', ['longest_streak' => $recap['longest_streak']]) }}</b> {{ __('in a row') }}</p>
            @endif
        </section>

        <section class="year-story__slide year-story__slide--rose">
            <p class="year-story__kicker">{{ __('Month by month') }}</p>
            <div class="year-story__months" aria-label="{{ __('Books finished each month') }}">
                @foreach ($recap['months'] as $i => $count)
                    <span style="--h: {{ $count ? max(6, $count / $maxMonth * 100) : 2 }}%"><b>{{ $count ?: '' }}</b><i>{{ \Carbon\Carbon::create()->month($i + 1)->translatedFormat('M')[0] }}</i></span>
                @endforeach
            </div>
            @if ($recap['busiest_month'])
                <p class="year-story__lead">{{ __(':busiest_month was your busiest month.', ['busiest_month' => $recap['busiest_month']]) }}</p>
            @endif
        </section>

        @if ($recap['top_authors']->isNotEmpty())
            <section class="year-story__slide year-story__slide--ink">
                <p class="year-story__kicker">{{ __('Your authors') }}</p>
                <ol class="year-story__list">
                    @foreach ($recap['top_authors'] as $author => $count)
                        <li><span>{{ $loop->iteration }}</span>{{ $author }} <small>{{ trans_choice(':count book|:count books', $count) }}</small></li>
                    @endforeach
                </ol>
                <p class="year-story__small">{{ trans_choice(':count different author in all.|:count different authors in all.', $recap['authors_count']) }}</p>
            </section>
        @endif

        @if ($recap['top_rated']->isNotEmpty())
            <section class="year-story__slide year-story__slide--gold">
                <p class="year-story__kicker">{{ __('Your favourite') }}</p>
                @php $fav = $recap['top_rated']->first(); @endphp
                @if ($fav->book->cover_url)
                    <img class="year-story__fav" src="{{ $fav->book->cover_src }}" alt="">
                @endif
                <h3 class="year-story__title">{{ $fav->book->title }}</h3>
                <p class="year-story__small">{{ $fav->book->author_name }} · {{ rtrim(rtrim(number_format((float) $fav->my_rating, 1), '0'), '.') }}★</p>
            </section>
        @endif

        @if ($recap['quote'])
            <section class="year-story__slide year-story__slide--wine">
                <p class="year-story__kicker">{{ __('The quote of your year') }}</p>
                <blockquote class="year-story__quote">“{{ Str::limit($recap['quote']->quote_text, 220) }}”</blockquote>
                <p class="year-story__small">— {{ $recap['quote']->book?->title }}</p>
            </section>
        @endif

        @if ($recap['badges']->isNotEmpty())
            <section class="year-story__slide year-story__slide--forest">
                <p class="year-story__kicker">{{ __('Badges you earned') }}</p>
                <p class="year-story__number" data-count-to="{{ $recap['badges']->count() }}">0</p>
                <p class="year-story__emojis">{{ $recap['badges']->take(12)->pluck('emoji')->implode(' ') }}</p>
            </section>
        @endif

        <section class="year-story__slide year-story__slide--night">
            <p class="year-story__kicker">{{ __('Your reading type') }}</p>
            <p class="year-story__type-emoji" aria-hidden="true">{{ $typeEmoji }}</p>
            <h3 class="year-story__title">{{ $typeName }}</h3>
            <p class="year-story__lead">{{ $typeLine }}</p>
        </section>

        <section class="year-story__slide year-story__slide--wine year-story__slide--last">
            <p class="year-story__kicker">{{ __('That was :year', ['year' => $recap['year']]) }}</p>
            <h2 class="year-story__huge">{{ __(':books books.', ['books' => $recap['books']]) }}<br>{{ __(':pages pages.', ['pages' => number_format($recap['pages'])]) }}</h2>
            <p class="year-story__lead">{{ __('Here’s to the next chapter. 📚') }}</p>
            <div class="year-story__actions">
                <button type="button" data-story-share data-url="{{ $shareUrl }}" data-text="My {{ $recap['year'] }} in books: {{ $recap['books'] }} books and {{ number_format($recap['pages']) }} pages on Bookworm 📚">{{ __('Share') }}</button>
                <button type="button" data-story-card>{{ __('Download card') }}</button>
                <button type="button" data-story-replay>{{ __('Watch again') }}</button>
            </div>
        </section>
    </div>

    <button type="button" class="year-story__tap year-story__tap--back" data-story-back aria-label="{{ __('Previous') }}"></button>
    <button type="button" class="year-story__tap year-story__tap--next" data-story-next aria-label="{{ __('Next') }}"></button>
</div>
