{{-- EPUB reader: the book as real pages, with themes, fonts, size, contents and Barnaby. --}}
<x-app-layout>
    @push('scripts')
        @vite(['resources/css/reader.css', 'resources/js/epub-reader.js'])
    @endpush
    <x-slot name="title">{{ __(':title · Reading', ['title' => $book->title]) }}</x-slot>

    <div class="page-shell py-4 sm:py-6">
        <div class="epub" data-epub-reader
             data-file-url="{{ $fileUrl }}"
             data-progress-url="{{ $progressUrl }}"
             data-reading-status="{{ $readingStatus }}"
             data-total-pages="{{ (int) (auth()->user()->shelfItems()->where('book_id', $book->id)->value('total_pages') ?: $book->page_count ?: 0) }}"
             data-book-key="epub-{{ $bookPdf->id }}"
             data-book-title="{{ $book->title }}"
             data-barnaby-recap-url="{{ route('barnaby.recap', $book) }}"
             data-drawings-url="{{ route('books.pdfs.drawings.index', [$book, $bookPdf], false) }}"
             data-theme="paper">
            <header class="epub__bar">
                <a href="{{ route('books.show', $book) }}" class="epub__btn" aria-label="Back to {{ $book->title }}">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                </a>
                <div class="min-w-0 flex-1">
                    <p class="epub__title">{{ $book->title }}</p>
                    <p class="epub__chapter" data-epub-chapter>{{ __('Opening…') }}</p>
                </div>
                <button type="button" class="epub__btn" data-ink-toggle aria-pressed="false" aria-label="{{ __('Draw on the page') }}" title="{{ __('Draw on the page') }}">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20l1.2-4.6L15.8 4.8a2 2 0 012.8 0l.6.6a2 2 0 010 2.8L8.6 18.8z"/><path d="M13.5 7l3.5 3.5"/><path d="M14 20h6" stroke-linecap="round"/></svg>
                </button>
                <button type="button" class="epub__btn" data-epub-toggle="toc" aria-label="{{ __('Contents') }}">☰</button>
                <button type="button" class="epub__btn" data-epub-toggle="settings" aria-label="{{ __('Reading settings') }}"><span class="font-serif font-bold">{{ __('Aa') }}</span></button>
                <button type="button" class="epub__btn" data-epub-recap aria-label="{{ __('Story so far (Barnaby)') }}"><x-barnaby-avatar class="h-7 w-7" /></button>
            </header>

            <div class="epub__stage">
                <div class="reader-scene" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                <button type="button" class="epub__turn epub__turn--prev" data-epub-prev aria-label="{{ __('Previous page') }}">‹</button>
                <div class="epub__page" data-epub-view></div>
                <button type="button" class="epub__turn epub__turn--next" data-epub-next aria-label="{{ __('Next page') }}">›</button>

                <aside class="epub__panel" data-epub-panel="toc" hidden>
                    <h2>{{ __('Contents') }}</h2>
                    <ol data-epub-toc></ol>
                </aside>
                <aside class="epub__panel" data-epub-panel="settings" hidden>
                    <h2>{{ __('Reading settings') }}</h2>
                    <p class="epub__label">{{ __('Theme') }}</p>
                    <div class="epub__choices">
                        @foreach (['paper' => __('Paper'), 'sepia' => __('Sepia'), 'night' => __('Night')] as $key => $label)
                            <button type="button" data-epub-theme="{{ $key }}" class="epub__swatch epub__swatch--{{ $key }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <p class="epub__label">{{ __('Reading places') }}</p>
                    <div class="reader-places">
                        @foreach (\App\Support\ReadingPlaces::all() as $key => $place)
                            <button type="button" data-epub-theme="{{ $key }}" class="place-swatch place-swatch--{{ $key }}">
                                <span class="place-swatch__scene" aria-hidden="true"><b>{{ __('Aa') }}</b></span>
                                <span>{{ $place['emoji'] }} {{ __($place['name']) }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="epub__label">{{ __('Font') }}</p>
                    <div class="epub__choices">
                        @foreach (['Literata' => 'Literata', 'EB Garamond' => 'Garamond', 'Atkinson Hyperlegible' => __('Clear'), 'original' => __('Book’s own')] as $font => $label)
                            <button type="button" data-epub-font="{{ $font }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <p class="epub__label">{{ __('Page turn') }}</p>
                    <div class="epub__choices">
                        @foreach (['curl' => __('Paper'), 'none' => __('None')] as $turnKey => $turnLabel)
                            <button type="button" data-epub-turn="{{ $turnKey }}">{{ $turnLabel }}</button>
                        @endforeach
                    </div>
                    <p class="epub__label">{{ __('Page sound') }}</p>
                    <div class="epub__choices">
                        @foreach (['on' => __('On'), 'off' => __('Off')] as $soundKey => $soundLabel)
                            <button type="button" data-epub-sound="{{ $soundKey }}">{{ $soundLabel }}</button>
                        @endforeach
                    </div>
                    <p class="epub__label">{{ __('Text size') }}</p>
                    <div class="epub__choices">
                        <button type="button" data-epub-size="-1" aria-label="{{ __('Smaller text') }}">A−</button>
                        <span data-epub-size-label>100%</span>
                        <button type="button" data-epub-size="1" aria-label="{{ __('Larger text') }}">A+</button>
                    </div>
                </aside>
                <aside class="epub__panel epub__panel--barnaby" data-epub-panel="barnaby" hidden>
                    <h2 class="flex items-center gap-2"><x-barnaby-avatar class="h-8 w-8" /> {{ __('Story so far') }}</h2>
                    <div class="barnaby-msg__bubble" data-epub-barnaby></div>
                </aside>
            </div>

            <x-reader-ink-bar />

            <footer class="epub__foot">
                <div class="epub__progress"><span data-epub-bar></span></div>
                <span data-epub-percent>0%</span>
            </footer>
        </div>
    </div>
</x-app-layout>
