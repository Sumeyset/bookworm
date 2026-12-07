@php($i = $insights)
@php($ty = $i['this_year'])
@php($ly = $i['last_year'])
@php($delta = fn ($now, $before) => $before ? (($now >= $before ? '+' : '') . round(($now - $before) / $before * 100) . '% ' . __('vs last year')) : ($now ? __('new this year') : ''))
<x-app-layout>
    <x-slot name="title">{{ __('Reading insights · Bookworm') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('✦ Your reading, understood')" :title="__('Reading insights')" :subtitle="__('How, when and what you read — so you can read more of what you love.')" />
    </x-slot>

    <div class="page-section space-y-6">
        {{-- Everyone sees this year at a glance --}}
        <section class="admin-stats" aria-label="{{ __('This year') }}">
            @foreach ([
                [__('Books this year'), $ty['books'], $delta($ty['books'], $ly['books'])],
                [__('Pages this year'), number_format($ty['pages']), $delta($ty['pages'], $ly['pages'])],
                [__('Reading days'), $ty['days'], $delta($ty['days'], $ly['days'])],
                [__('Current streak'), trans_choice(':count day|:count days', $i['current_streak']), __('longest ever: :count', ['count' => $i['longest_streak']])],
            ] as [$label, $value, $note])
                <div class="bw-card admin-stat">
                    <p class="admin-stat__label">{{ $label }}</p>
                    <p class="admin-stat__value">{{ $value }}</p>
                    <p class="admin-stat__note">{{ $note }}</p>
                </div>
            @endforeach
        </section>

        <div class="insights-locked {{ $pro ? '' : 'is-locked' }}">
            <div class="insights-grid" @unless ($pro) aria-hidden="true" inert @endunless>
                <section class="bw-card p-5 lg:col-span-2" aria-labelledby="months-title">
                    <h2 id="months-title" class="insights-title">{{ __('Pages per month') }}</h2>
                    <div class="admin-chart" role="img" aria-label="{{ __('Pages read in each of the last 12 months') }}">
                        @foreach ($i['months'] as $month)
                            <div class="admin-chart__day" title="{{ $month['label'] }}: {{ $month['value'] }}">
                                <div class="admin-chart__bars"><span class="admin-chart__bar admin-chart__bar--signups" style="width: 70%; height: {{ round($month['value'] / $i['months_max'] * 100) }}%"></span></div>
                                <span class="admin-chart__label">{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="bw-card p-5" aria-labelledby="habits-title">
                    <h2 id="habits-title" class="insights-title">{{ __('Your habits') }}</h2>
                    <dl class="insights-list">
                        <div><dt>{{ __('Pages on a reading day') }}</dt><dd>{{ $i['pages_per_day'] ?: '—' }}</dd></div>
                        <div><dt>{{ __('Your best reading day') }}</dt><dd>{{ $i['best_weekday'] ?? '—' }}</dd></div>
                        <div><dt>{{ __('Days to finish a book') }}</dt><dd>{{ $i['days_to_finish'] ?? '—' }}</dd></div>
                        <div><dt>{{ __('Listening this year') }}</dt><dd>{{ intdiv($ty['minutes'], 60) }}h {{ $ty['minutes'] % 60 }}m</dd></div>
                        <div><dt>{{ __('Longest book you finished') }}</dt><dd>{{ $i['longest_book']?->book?->title ?? '—' }}</dd></div>
                    </dl>
                </section>

                <section class="bw-card p-5" aria-labelledby="authors-title">
                    <h2 id="authors-title" class="insights-title">{{ __('Authors you return to') }}</h2>
                    @forelse ($i['top_authors'] as $author => $count)
                        <p class="insights-row"><a href="{{ route('authors.show', rawurlencode($author)) }}">{{ $author }}</a><span>{{ trans_choice(':count book|:count books', $count) }}</span></p>
                    @empty
                        <p class="text-sm text-tan">{{ __('Finish a few books to see your favourite authors.') }}</p>
                    @endforelse
                </section>

                <section class="bw-card p-5" aria-labelledby="ratings-title">
                    <h2 id="ratings-title" class="insights-title">{{ __('How you rate') }}</h2>
                    <p class="text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Average:') }} <b>{{ $i['average_rating'] ?? '—' }}</b> ★</p>
                    @php($maxRating = max(1, $i['ratings']->max()))
                    @foreach ($i['ratings'] as $star => $count)
                        <p class="insights-bar"><span>{{ $star }}★</span><i><i style="width: {{ round($count / $maxRating * 100) }}%"></i></i><span>{{ $count }}</span></p>
                    @endforeach
                </section>

                <section class="bw-card p-5" aria-labelledby="year-title">
                    <h2 id="year-title" class="insights-title">{{ __(':year vs :year2', ['year' => now()->year, 'year2' => now()->year - 1]) }}</h2>
                    @foreach (['books' => __('Books'), 'pages' => __('Pages'), 'days' => __('Reading days')] as $key => $label)
                        <p class="insights-row"><span>{{ $label }}</span><span><b>{{ number_format($ty[$key]) }}</b> {{ __('vs :key', ['key' => number_format($ly[$key])]) }}</span></p>
                    @endforeach
                    @foreach ($i['formats'] as $format => $count)
                        <p class="insights-row"><span>{{ __(\App\Models\UserBookShelf::FORMATS[$format] ?? $format) }}</span><span>{{ $count }}</span></p>
                    @endforeach
                </section>
            </div>

            @unless ($pro)
                <div class="insights-lock">
                    <div class="bw-card flex max-w-md flex-col items-center p-7 shadow-2xl">
                    <p class="text-3xl" aria-hidden="true">✦</p>
                    <h2 class="font-display text-3xl font-bold text-ink dark:text-[#F4E9E2]">{{ __('See all your insights with Pro') }}</h2>
                    <p class="mt-2 max-w-sm text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Pages per month, your best reading day, how fast you finish, the authors you love and how you rate — all from your own reading.') }}</p>
                    <a href="{{ route('pro.show') }}" class="btn-primary mt-4">{{ __('Try Pro') }}</a>
                    </div>
                </div>
            @endunless
        </div>
    </div>
</x-app-layout>
