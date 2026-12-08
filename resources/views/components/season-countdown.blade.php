{{--
    How long the Christmas things are still out: "🎄 Christmas only · 12 d 05:43:10" (ticking, resources/js/festive.js),
    or "🎄 Back on 1 December" outside the season. See App\Support\Season.
--}}
@php
    $ends = \App\Support\Season::christmasEnds();
    $left = $ends ? max(0, $ends->getTimestamp() - time()) : 0;
    $days = intdiv($left, 86400);
@endphp
@if ($ends)
    <span {{ $attributes->class(['season-tag']) }}>
        <span aria-hidden="true">🎄</span> {{ __('Christmas only') }} ·
        <time datetime="{{ $ends->toIso8601String() }}" data-countdown="{{ $ends->getTimestamp() }}" data-day="{{ __(':count d') }}"
              aria-label="{{ trans_choice(':count day left|:count days left', max(1, $days)) }}"
              title="{{ __('Until :date', ['date' => $ends->isoFormat('D MMMM')]) }}">{{ str_replace(':count', $days, __(':count d')) }} {{ gmdate('H:i:s', $left % 86400) }}</time>
    </span>
@else
    <span {{ $attributes->class(['season-tag', 'is-away']) }}>
        <span aria-hidden="true">🎄</span> {{ __('Back on :date', ['date' => \App\Support\Season::christmasStarts()->locale(app()->getLocale())->isoFormat('D MMMM')]) }}
    </span>
@endif
