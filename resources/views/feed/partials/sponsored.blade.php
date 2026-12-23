{{-- A sponsored book pick: always labelled, only books, never for Pro members. --}}
@php($sponsored = \App\Models\SponsoredBook::pickFor(auth()->user()))
@if ($sponsored && $sponsored->book)
    <div class="bw-card p-5">
        <p class="flex items-center justify-between gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-tan">
            <span>{{ __('Sponsored') }} · {{ $sponsored->sponsor }}</span>
            <a href="{{ route('advertise') }}" class="normal-case tracking-normal underline underline-offset-2">{{ __('Why?') }}</a>
        </p>
        <a href="{{ route('sponsored.go', $sponsored) }}" @if ($sponsored->url) target="_blank" rel="sponsored noopener" @endif class="mt-3 flex gap-3">
            <x-book-cover :book="$sponsored->book" class="w-16 shrink-0" />
            <span class="min-w-0">
                <span class="block font-serif text-lg font-semibold leading-tight text-ink dark:text-[#F4E9E2]">{{ $sponsored->book->title }}</span>
                <span class="block text-xs text-tan">{{ $sponsored->book->author_name }}</span>
                @if ($sponsored->blurb)<span class="mt-2 block text-sm text-walnut dark:text-[#d4c2b9]">{{ $sponsored->blurb }}</span>@endif
            </span>
        </a>
        <p class="mt-3 text-xs text-tan"><a href="{{ route('pro.show') }}" class="underline underline-offset-2">{{ __('No sponsored picks with Pro ✦') }}</a></p>
    </div>
@endif
