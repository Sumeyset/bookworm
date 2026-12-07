@props(['on' => false, 'mine' => false])
{{-- Hides a spoiler behind a blur until the reader chooses to see it. The writer sees it as is, with a small tag. --}}
@if ($on && ! $mine)
    <div x-data="{ shown: false }" {{ $attributes->class('bw-spoiler') }} :class="shown && 'is-shown'">
        <div class="bw-spoiler__body" :aria-hidden="shown ? 'false' : 'true'" aria-hidden="true">{{ $slot }}</div>
        <button type="button" class="bw-spoiler__veil" x-show="!shown" @click.stop="shown = true">
            <span aria-hidden="true">🙈</span> <b>{{ __('Spoiler') }}</b> <span>· {{ __('tap to show') }}</span>
        </button>
    </div>
@else
    <div {{ $attributes }}>
        @if ($on)<span class="bw-spoiler-tag">🙈 {{ __('Spoiler') }}</span>@endif
        {{ $slot }}
    </div>
@endif
