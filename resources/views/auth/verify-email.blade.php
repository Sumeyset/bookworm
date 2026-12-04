<x-guest-layout>
    <x-slot name="title">{{ __('Confirm your email · Bookworm') }}</x-slot>
    <div class="text-center sm:text-left">
        <p class="text-4xl" aria-hidden="true">📬</p>
        <p class="eyebrow mt-3">{{ __('One last step') }}</p>
        <h1 class="font-display mt-1 text-4xl font-bold text-ink dark:text-[#F4E9E2]">{{ __('Check your email') }}</h1>
        <p class="mt-3 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">
            {{ __('We sent a link to') }} <b class="text-ink dark:text-[#F4E9E2]">{{ auth()->user()->email }}</b>{{ __('. Open it to confirm it’s you, and your shelf is ready. It can take a minute — and do check your spam folder.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <p class="mt-5 rounded-2xl bg-[#7f9a6a]/15 px-4 py-3 text-sm font-semibold text-[#4f6b3f] dark:text-[#b9d3a6]" role="status">{{ __('A new link is on its way.') }}</p>
    @endif

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn-primary">{{ __('Send the link again') }}</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-ghost">{{ __('Log out') }}</button>
        </form>
    </div>
    <p class="mt-4 text-xs text-tan dark:text-[#c7a491]">{{ __('Wrong address? Log out and sign up again with the right one.') }}</p>
</x-guest-layout>
