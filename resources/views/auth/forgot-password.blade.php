<x-guest-layout>
    <x-slot name="title">Reset your password · Bookworm</x-slot>
    <p class="eyebrow">Locked out?</p>
    <h1 class="font-display mt-1 text-4xl font-bold text-ink dark:text-[#F4E9E2]">Reset your password</h1>
    <p class="mt-2 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">Type the email you signed up with and we’ll send you a link to choose a new password.</p>

    @if (session('status'))
        <div class="mt-5 rounded-2xl bg-[#7f9a6a]/15 px-4 py-3 text-sm text-[#4f6b3f] dark:text-[#b9d3a6]" role="status">
            <p class="font-semibold">{{ session('status') }}</p>
            <p class="mt-1">It usually arrives within a minute. Not there? Check your spam or “Promotions” folder, and make sure it’s the email you signed up with.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-2 block w-full px-4 py-3" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <button class="btn-primary w-full">{{ session('status') ? 'Send the link again' : 'Email me a reset link' }}</button>
    </form>

    <p class="mt-6 text-center text-sm text-walnut dark:text-[#d4c2b9]">
        Still stuck? <a href="{{ route('help.show', ['topic' => 'account']) }}" class="font-semibold text-burgundy underline underline-offset-4 dark:text-burgundy-dark">Ask us for help</a> — a real person answers.
        <br><a href="{{ route('login') }}" class="mt-2 inline-block text-tan underline underline-offset-4">Back to log in</a>
    </p>
</x-guest-layout>
