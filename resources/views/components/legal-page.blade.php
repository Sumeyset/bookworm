@props(['title', 'updated'])
<x-app-layout>
    <x-slot name="title">{{ $title }} · Bookworm</x-slot>
    <x-slot name="header">
        <x-page-header eyebrow="The small print, kept short" :title="$title" :subtitle="'Last updated ' . $updated" />
    </x-slot>
    <div class="page-section">
        <article class="bw-card legal-text mx-auto max-w-3xl p-6 sm:p-10">
            {{ $slot }}
            <p class="legal-text__contact">Questions? Write to <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.</p>
        </article>
        <p class="mt-6 text-center text-sm text-tan">
            <a href="{{ route('privacy') }}" class="underline underline-offset-4">Privacy</a> ·
            <a href="{{ route('terms') }}" class="underline underline-offset-4">Terms</a>
        </p>
    </div>
</x-app-layout>
