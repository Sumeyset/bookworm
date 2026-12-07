{{--
    Barnaby the worm: the worm from the Bookworm logo, in its burgundy and gold medallion.
    Pass size (in CSS pixels) when the avatar is drawn bigger than 48px, so the browser picks a sharp file.
--}}
@props(['size' => 48])
<img src="{{ asset('images/brand/bookworm-mark-96.webp') }}"
     srcset="{{ asset('images/brand/bookworm-mark-48.webp') }} 48w, {{ asset('images/brand/bookworm-mark-96.webp') }} 96w, {{ asset('images/brand/bookworm-mark-144.webp') }} 144w, {{ asset('images/brand/bookworm-mark.webp') }} 249w"
     sizes="{{ (int) $size }}px"
     {{ $attributes->merge(['alt' => '', 'aria-hidden' => 'true', 'width' => 48, 'height' => 48, 'decoding' => 'async', 'draggable' => 'false'])->class('rounded-full object-contain') }}>
