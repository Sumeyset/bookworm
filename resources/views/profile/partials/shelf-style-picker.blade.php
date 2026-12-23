{{-- Pick how your shelf looks. Expects $current (style key). --}}
@php
    $thumbs = [
        'tree' => [\App\Support\StaticAsset::url(\App\Support\TreeBackdrop::IMAGE), '52% 35%'],
        'christmas' => [\App\Support\StaticAsset::url('images/shelves/christmas-tree-shelf.webp'), '50% 45%'],
        'wall' => [\App\Support\StaticAsset::url('images/shelves/wall-shelf.webp'), '50% 50%'],
        'window' => [\App\Support\StaticAsset::url('images/shelves/window-nook-thumb.webp'), '50% 40%'],
    ];
@endphp
<dialog id="shelf-style-dialog" class="bw-dialog shelf-styles" aria-labelledby="shelf-style-title">
    <div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-tan dark:text-[#c7a491]">{{ __('Make it yours') }}</p>
                <h4 id="shelf-style-title" class="mt-1 font-serif text-2xl font-semibold text-ink dark:text-[#f4e9e2]">{{ __('Shelf style') }}</h4>
                <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Visitors see your shelf in the style you pick. Your books stay on the same shelves.') }}</p>
            </div>
            <button type="button" class="ig-icon !h-9 !w-9" data-close-shelf-styles aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3">
            @foreach (\App\Support\ShelfStyle::STYLES as $key => [$name, $description])
                @php
                    $seasonal = isset(\App\Support\ShelfStyle::SEASONAL[$key]);
                    $away = ! \App\Support\ShelfStyle::available($key);
                    $proOnly = \App\Support\ShelfStyle::isPro($key);
                    $proLocked = $proOnly && $current !== $key && \App\Support\Pro::locked(auth()->user());
                @endphp
                <form method="POST" action="{{ route('shelf.style') }}" data-scroll-top>
                    @csrf
                    <input type="hidden" name="style" value="{{ $key }}">
                    <button type="submit" class="shelf-style-card {{ $current === $key ? 'is-current' : '' }} {{ $away ? 'is-away' : '' }}" @if ($current === $key) aria-current="true" @endif @disabled($away)>
                        <span class="shelf-style-thumb" style="--thumb: url('{{ $thumbs[$key][0] }}'); --thumb-pos: {{ $thumbs[$key][1] }}; " aria-hidden="true"></span>
                        <span class="mt-2 block font-semibold text-ink dark:text-[#f4e9e2]">{{ __($name) }} @if ($proOnly)<span class="pro-badge pro-badge--sm">{{ __('✦ PRO') }}</span>@endif @if ($current === $key)<span class="text-xs font-semibold text-burgundy dark:text-[#E9A2AE]">{{ __('· Current') }}</span>@endif</span>
                        <span class="mt-0.5 block text-xs leading-snug text-tan">{{ __($description) }}</span>
                        @if ($seasonal)<x-season-countdown class="mt-1.5" />@endif
                        @if ($proLocked)<span class="mt-1.5 block text-xs font-semibold text-burgundy dark:text-[#E9A2AE]">{{ __('Unlock with Pro →') }}</span>@endif
                    </button>
                </form>
            @endforeach
        </div>
    </div>
</dialog>
