<x-guest-layout>
    <div class="text-center">
        <p class="text-4xl" aria-hidden="true">📭</p>
        <h1 class="mt-2 font-serif text-2xl font-semibold text-ink">{{ __('You’re unsubscribed') }}</h1>
        <p class="mt-2 text-sm text-walnut">{{ __('No more weekly emails. You can turn them back on any time in your settings.') }}</p>
        <a href="{{ route('home') }}" class="btn-primary mt-5 inline-flex">{{ __('Back to Bookworm') }}</a>
    </div>
</x-guest-layout>
