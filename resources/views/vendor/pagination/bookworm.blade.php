{{-- Page numbers in Bookworm's style (accessible: the current page is marked, disabled arrows are plain text). --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pages" class="bw-pages">
        @if ($paginator->onFirstPage())
            <span class="bw-pages__arrow is-disabled" aria-hidden="true">← Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="bw-pages__arrow">← Previous</a>
        @endif

        <span class="bw-pages__numbers">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="bw-pages__gap" aria-hidden="true">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="bw-pages__num is-current" aria-current="page"><span class="sr-only">Page </span>{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="bw-pages__num"><span class="sr-only">Page </span>{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="bw-pages__arrow">Next →</a>
        @else
            <span class="bw-pages__arrow is-disabled" aria-hidden="true">Next →</span>
        @endif
    </nav>
@endif
