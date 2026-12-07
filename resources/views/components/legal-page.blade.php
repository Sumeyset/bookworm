@props(['title', 'updated'])
<x-app-layout>
    <x-slot name="title">{{ __(':title · Bookworm', ['title' => $title]) }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('The small print, kept short')" :title="$title" :subtitle="__('Last updated :date', ['date' => $updated])" />
    </x-slot>
    <div class="page-section">
        <article class="bw-card legal-text mx-auto max-w-3xl p-6 sm:p-10">
            {{ $slot }}
            <p class="legal-text__contact">{{ __('Questions? Write to') }} <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.</p>
        </article>
        <p class="mt-6 text-center text-sm text-tan">
            <a href="{{ route('privacy') }}" class="underline underline-offset-4">{{ __('Privacy') }}</a> ·
            <a href="{{ route('terms') }}" class="underline underline-offset-4">{{ __('Terms') }}</a>
        </p>
    </div>
</x-app-layout>
