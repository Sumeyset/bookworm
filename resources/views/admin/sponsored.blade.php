<x-app-layout>
    <x-slot name="title">{{ __('Sponsored books · Bookworm admin') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Admin')" :title="__('Sponsored books')" :subtitle="__('Books a publisher or bookshop pays to show in the feed. Each one is labelled “Sponsored”, Pro members never see them, and sponsors only get total views and clicks.')">
            <x-slot name="actions">
                <a href="{{ route('advertise') }}" class="btn-ghost">{{ __('Advertise page') }}</a>
                <a href="{{ route('admin.index') }}" class="btn-ghost">{{ __('← Dashboard') }}</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $fields = function (\App\Models\SponsoredBook $pick, string $id) {
            return [
                ['book_id', __('Book ID (the number in the book’s address, /books/…)'), 'number', $pick->book_id],
                ['sponsor', __('Sponsor (publisher or shop name)'), 'text', $pick->sponsor],
                ['blurb', __('One line about the book (optional, max 240)'), 'text', $pick->blurb],
                ['url', __('Link (optional, https). Empty = the book’s page on Bookworm'), 'url', $pick->url],
                ['starts_on', __('From'), 'date', $pick->starts_on?->toDateString()],
                ['ends_on', __('Until'), 'date', $pick->ends_on?->toDateString()],
            ];
        };
    @endphp

    <div class="page-section space-y-6">
        @if (session('status'))
            <p class="rounded-2xl bg-sage/15 px-4 py-3 text-sm font-semibold text-ink dark:text-[#F4E9E2]" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-2xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:bg-red-950/30 dark:text-red-200" role="alert">{{ $errors->first() }}</p>
        @endif

        @foreach ($picks as $pick)
            <form method="POST" action="{{ route('admin.sponsored.update', $pick) }}" class="bw-card p-5">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-serif text-lg font-semibold text-ink dark:text-[#F4E9E2]">{{ $pick->book?->title ?? '—' }} <span class="text-sm text-tan">· {{ $pick->sponsor }}</span> @if ($pick->isLive())<span class="find-copy__partner">{{ __('Live') }}</span>@endif</p>
                    <p class="text-sm text-tan">{{ __(':views views · :clicks clicks', ['views' => number_format($pick->impressions), 'clicks' => number_format($pick->clicks)]) }}@if ($pick->impressions) · {{ round($pick->clicks / $pick->impressions * 100, 1) }}%@endif</p>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($fields($pick, 'p' . $pick->id) as [$name, $label, $type, $value])
                        <label class="block text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ $label }}
                            <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" class="bw-input mt-1 w-full" @if (! in_array($name, ['blurb', 'url'], true)) required @endif>
                        </label>
                    @endforeach
                </div>
                <label class="mt-3 flex items-center gap-2 text-sm font-semibold text-ink dark:text-[#F4E9E2]"><input type="checkbox" name="active" value="1" @checked($pick->active)> {{ __('Active') }}</label>
                <button class="btn-primary mt-3 min-h-0 py-2">{{ __('Save') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.sponsored.destroy', $pick) }}" class="-mt-4 text-right" data-confirm="Remove this sponsored book?">@csrf @method('DELETE')
                <button class="text-xs font-semibold text-red-700 underline dark:text-red-300">{{ __('Remove') }}</button>
            </form>
        @endforeach

        <form method="POST" action="{{ route('admin.sponsored.store') }}" class="bw-card p-5">
            @csrf
            <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Add a sponsored book') }}</h2>
            <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Only real books that fit Bookworm. If the book isn’t on Bookworm yet, add it first and use its number.') }}</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($fields(new \App\Models\SponsoredBook(['starts_on' => today(), 'ends_on' => today()->addDays(13)]), 'new') as [$name, $label, $type, $value])
                    <label class="block text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ $label }}
                        <input name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" class="bw-input mt-1 w-full" @if (! in_array($name, ['blurb', 'url'], true)) required @endif>
                    </label>
                @endforeach
            </div>
            <label class="mt-3 flex items-center gap-2 text-sm font-semibold text-ink dark:text-[#F4E9E2]"><input type="checkbox" name="active" value="1" checked> {{ __('Active') }}</label>
            <button class="btn-primary mt-3 min-h-0 py-2">{{ __('Add') }}</button>
        </form>
    </div>
</x-app-layout>
