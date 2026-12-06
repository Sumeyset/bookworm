{{-- The drawing tools shared by the PDF and EPUB readers (driven by resources/js/reader-ink.js). --}}
<div class="reader-ink-bar" data-ink-toolbar role="toolbar" aria-label="{{ __('Drawing tools') }}" data-clear-confirm="{{ __('Erase all the ink on these pages?') }}" hidden>
    <div class="reader-ink-bar__group" role="group" aria-label="{{ __('Tool') }}">
        <button type="button" data-ink-tool="pen" aria-pressed="true" title="{{ __('Pen') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 20l1.2-4.6L15.8 4.8a2 2 0 012.8 0l.6.6a2 2 0 010 2.8L8.6 18.8z"/></svg>
            <span>{{ __('Pen') }}</span>
        </button>
        <button type="button" data-ink-tool="marker" aria-pressed="false" title="{{ __('Highlighter') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M9 11l-5 5v4h4l5-5M14 6l4 4M12 8l6-6 4 4-6 6z"/></svg>
            <span>{{ __('Highlighter') }}</span>
        </button>
        <button type="button" data-ink-tool="eraser" aria-pressed="false" title="{{ __('Eraser') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M7 20h13M5.5 14.5l8-8a2 2 0 012.8 0l2.2 2.2a2 2 0 010 2.8L12 18H8.5z"/></svg>
            <span>{{ __('Eraser') }}</span>
        </button>
    </div>
    <div class="reader-ink-bar__group" role="group" aria-label="{{ __('Colour') }}">
        @foreach (['#1f1a17' => __('Black'), '#b91c1c' => __('Red'), '#1d4ed8' => __('Blue'), '#15803d' => __('Green'), '#facc15' => __('Yellow'), '#f472b6' => __('Pink')] as $inkColor => $inkLabel)
            <button type="button" class="reader-ink-bar__color" data-ink-color="{{ $inkColor }}" aria-pressed="false" aria-label="{{ $inkLabel }}" title="{{ $inkLabel }}" style="--ink: {{ $inkColor }}"></button>
        @endforeach
    </div>
    <div class="reader-ink-bar__group" role="group" aria-label="{{ __('Size') }}">
        @foreach (['fine' => 4, 'medium' => 7, 'bold' => 11] as $inkSize => $dot)
            <button type="button" class="reader-ink-bar__size" data-ink-size="{{ $inkSize }}" aria-pressed="false" aria-label="{{ __(ucfirst($inkSize)) }}" title="{{ __(ucfirst($inkSize)) }}"><span style="width: {{ $dot }}px; height: {{ $dot }}px"></span></button>
        @endforeach
    </div>
    <div class="reader-ink-bar__group" role="group" aria-label="{{ __('Actions') }}">
        <button type="button" data-ink-undo title="{{ __('Undo') }} (Ctrl+Z)">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 010 12h-3"/></svg>
            <span class="sr-only">{{ __('Undo') }}</span>
        </button>
        <button type="button" data-ink-clear title="{{ __('Clear these pages') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
            <span class="sr-only">{{ __('Clear these pages') }}</span>
        </button>
        <button type="button" class="reader-ink-bar__done" data-ink-done>{{ __('Done') }}</button>
    </div>
</div>
