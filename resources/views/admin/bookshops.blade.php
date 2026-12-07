<x-app-layout>
    <x-slot name="title">{{ __('Bookshops · Bookworm admin') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Admin')" :title="__('Bookshops & partners')" :subtitle="__('Where readers can borrow or buy a copy. Add local shops, paste affiliate codes, and see how many readers each shop gets.')">
            <x-slot name="actions"><a href="{{ route('admin.index') }}" class="btn-ghost">{{ __('← Dashboard') }}</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="page-section space-y-6">
        @if (session('status'))
            <p class="rounded-2xl bg-sage/15 px-4 py-3 text-sm font-semibold text-ink dark:text-[#F4E9E2]" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-2xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:bg-red-950/30 dark:text-red-200" role="alert">{{ $errors->first() }}</p>
        @endif

        <section class="bw-card p-5">
            <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Readers sent to shops (last 30 days)') }}</h2>
            <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">
                {{ __(':recent_clicks clicks.', ['recent_clicks' => number_format($shops->sum('recent_clicks'))]) }}
                @if ($topCountries->isNotEmpty()) {{ __('Top countries: :list.', ['list' => $topCountries->map(fn ($n, $c) => $c . ' ' . $n)->implode(' · ')]) }} @endif
                {{ __('Use these numbers when you pitch a partnership to a bookshop.') }}
            </p>
        </section>

        @foreach ($shops as $shop)
            <form method="POST" action="{{ route('admin.bookshops.update', $shop) }}" class="bw-card bookshop-form p-5">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-serif text-lg font-semibold text-ink dark:text-[#F4E9E2]">{{ $shop->emoji }} {{ $shop->name }} @if ($shop->is_partner)<span class="find-copy__partner">{{ __('Partner') }}</span>@endif @unless ($shop->active)<span class="text-sm text-tan">{{ __('(hidden)') }}</span>@endunless</p>
                    <p class="text-sm text-tan">{{ __(':recent_clicks clicks in 30 days · :count all time', ['recent_clicks' => $shop->recent_clicks, 'count' => $shop->clicks_count]) }}</p>
                </div>
                @include('admin.partials.bookshop-fields', ['shop' => $shop])
                <div class="mt-3 flex flex-wrap gap-2">
                    <button class="btn-primary min-h-0 py-2">{{ __('Save') }}</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.bookshops.destroy', $shop) }}" class="-mt-4 text-right" data-confirm="Remove {{ $shop->name }}?">@csrf @method('DELETE')
                <button class="text-xs font-semibold text-red-700 underline dark:text-red-300">{{ __('Remove :name', ['name' => $shop->name]) }}</button>
            </form>
        @endforeach

        <form method="POST" action="{{ route('admin.bookshops.store') }}" class="bw-card bookshop-form p-5">
            @csrf
            <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Add a shop') }}</h2>
            <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('For a local shop: open its website, search for any book, and copy the address of the results page. Replace the book’s name in it with') }} <code>{query}</code>.</p>
            @include('admin.partials.bookshop-fields', ['shop' => new \App\Models\Bookshop(['active' => true, 'kind' => 'buy', 'sort' => 100])])
            <button class="btn-primary mt-3 min-h-0 py-2">{{ __('Add shop') }}</button>
        </form>
    </div>
</x-app-layout>
