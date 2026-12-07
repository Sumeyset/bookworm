<x-guest-layout>
    <x-slot name="title">{{ __('Two-step sign-in') }} · Bookworm</x-slot>
    <div x-data="{ recovery: false }">
        <p class="eyebrow">{{ __('One more step') }}</p>
        <h1 class="font-display mt-1 text-4xl font-bold text-ink dark:text-[#F4E9E2]">{{ __('Enter your code') }}</h1>
        <p class="mt-2 text-sm leading-6 text-walnut dark:text-[#d4c2b9]" x-show="! recovery">{{ __('Open your authenticator app and type the 6-digit code for Bookworm.') }}</p>
        <p class="mt-2 text-sm leading-6 text-walnut dark:text-[#d4c2b9]" x-show="recovery" x-cloak>{{ __('Type one of the recovery codes you saved when you turned on two-step sign-in.') }}</p>

        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-5 space-y-4">
            @csrf
            <div x-show="! recovery">
                <label for="code" class="sr-only">{{ __('Code') }}</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus class="bw-input block w-full py-3 text-center font-mono text-2xl tracking-[0.4em]" :disabled="recovery">
            </div>
            <div x-show="recovery" x-cloak>
                <label for="recovery_code" class="sr-only">{{ __('Recovery code') }}</label>
                <input id="recovery_code" name="recovery_code" autocomplete="off" maxlength="20" class="bw-input block w-full py-3 text-center font-mono text-lg" :disabled="! recovery" placeholder="{{ __('abcd-efgh') }}">
            </div>
            <x-input-error :messages="$errors->get('code')" />
            <button class="btn-primary w-full">{{ __('Sign in') }}</button>
        </form>
        <p class="mt-5 text-center text-sm">
            <button type="button" class="text-tan underline underline-offset-4" @click="recovery = ! recovery" x-text="recovery ? @js(__('Use a code from the app')) : @js(__('Lost your phone? Use a recovery code'))"></button>
        </p>
    </div>
</x-guest-layout>
