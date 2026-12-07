{{-- Link previews (WhatsApp, iMessage, Instagram, X…) and search engines. --}}
@php
    $metaTitle = trim(strip_tags((string) ($title ?? __('Bookworm — Your reading life, beautifully shelved'))));
    $metaDescription = $metaDescription ?? __('Bookworm gives your books a cosy room of their own. Track your reading, keep a streak, read with friends and get recommendations from Barnaby the bookworm.');
@endphp
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:site_name" content="Bookworm">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('images/og-image.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Bookworm: a window nook with a view of autumn fields. Your reading life, beautifully shelved.">
<meta name="twitter:card" content="summary_large_image">
