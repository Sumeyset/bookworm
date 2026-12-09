@php
    $who = $item->user->name;
    $words = trim((string) ($item->isQuote() ? '“' . $item->quote_text . '”' : $item->body));
    $previewText = $item->is_spoiler ? __('Contains spoilers — open to read.') : Str::limit(preg_replace('/\s+/', ' ', $words), 180);
    $previewImage = ! $item->is_spoiler && $item->photos->isNotEmpty() ? $item->photos->first()->url() : null;
@endphp
<x-app-layout>
    <x-slot name="title">{{ $item->book ? __(':user on :book', ['user' => $who, 'book' => $item->book->title]) : __(':user on Bookworm', ['user' => $who]) }}</x-slot>
    <x-slot name="metaDescription">{{ $previewText ?: __('A post on Bookworm, a cosy home for readers.') }}</x-slot>
    <x-slot name="metaImage">{{ $previewImage }}</x-slot>

    <div class="page-section">
        <div class="mx-auto max-w-[30rem] space-y-4">
            @auth
                <a href="{{ route('feed.index') }}" class="btn-ghost min-h-0 py-2"><span aria-hidden="true">&larr;</span> {{ __('Back to the feed') }}</a>
            @endauth
            @include('feed.partials.card', ['item' => $item])
            @guest
                <section class="rounded-3xl border border-warmborder bg-paper p-5 text-center shadow-sm dark:border-[#4B3035] dark:bg-raised">
                    <p class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __(':name shared this on Bookworm', ['name' => Str::before($who, ' ')]) }}</p>
                    <p class="mt-1.5 text-sm leading-6 text-tan">{{ __('A cosy home for readers: track your books, share quotes and read with friends.') }}</p>
                    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-center">
                        <a href="{{ route('register') }}" class="btn-primary justify-center">{{ __('Join Bookworm — it’s free') }}</a>
                        <a href="{{ route('login') }}" class="btn-ghost justify-center">{{ __('Log in') }}</a>
                    </div>
                </section>
            @endguest
        </div>
    </div>
</x-app-layout>
