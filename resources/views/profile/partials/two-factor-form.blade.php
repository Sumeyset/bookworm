@php($pending = $user->two_factor_secret && ! $user->two_factor_confirmed_at)
<section id="two-factor" class="scroll-mt-28 space-y-4">
    @if (session('status') === 'two-factor-required')
        <p class="rounded-2xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900 dark:bg-amber-950/30 dark:text-amber-200" role="alert">{{ __('Admin pages need two-step sign-in. Turn it on below, then open the dashboard again.') }}</p>
    @endif

    @if (\App\Support\TwoFactor::enabled($user))
        <p class="flex items-center gap-2 text-sm font-semibold text-[#4f6b3f] dark:text-[#b9d3a6]">✅ {{ __('Two-step sign-in is on.') }}</p>
        <p class="text-sm leading-6 text-walnut dark:text-[#d4c2b9]">{{ __('When you sign in, Bookworm asks for a code from your authenticator app. Keep your recovery codes somewhere safe in case you lose your phone.') }}</p>

        @if (session('recoveryCodes'))
            <div class="rounded-2xl border border-gold/40 bg-parchment/60 p-4 dark:bg-white/5">
                <p class="font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Your recovery codes') }}</p>
                <p class="mt-1 text-xs text-tan">{{ __('Each works once if you can’t use your phone. Save them now — they won’t be shown again.') }}</p>
                <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-ink dark:text-[#F4E9E2]">
                    @foreach (session('recoveryCodes') as $code)<li class="rounded-lg bg-white/70 px-2 py-1 text-center dark:bg-black/20">{{ $code }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.recovery-codes') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Your password') }}
                <input type="password" name="current_password" required autocomplete="current-password" class="bw-input mt-1 block w-56 py-2 text-sm">
            </label>
            <button class="btn-ghost min-h-0 py-2">{{ __('New recovery codes') }}</button>
            <button formaction="{{ route('two-factor.disable') }}" name="_method" value="DELETE" class="btn-ghost min-h-0 py-2 !text-red-700 dark:!text-red-300" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ __('Turn off two-step sign-in?') }}">{{ __('Turn off') }}</button>
        </form>
    @elseif ($pending)
        <p class="text-sm leading-6 text-walnut dark:text-[#d4c2b9]">{{ __('1. Open an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password…) and scan this code — or type the key by hand.') }}</p>
        @php($url = \App\Support\TwoFactor::otpauthUrl($user, $user->two_factor_secret))
        <div class="flex flex-wrap items-center gap-5">
            <canvas data-qr="{{ $url }}" width="180" height="180" class="rounded-xl bg-white p-2" role="img" aria-label="{{ __('QR code for your authenticator app') }}"></canvas>
            <div class="min-w-0">
                <p class="text-xs text-tan">{{ __('Key') }}</p>
                <p class="break-all font-mono text-sm font-semibold tracking-wider text-ink dark:text-[#F4E9E2]">{{ trim(chunk_split($user->two_factor_secret, 4, ' ')) }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm text-walnut dark:text-[#d4c2b9]">{{ __('2. Type the 6-digit code it shows') }}
                <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required class="bw-input mt-1 block w-40 py-2 text-center font-mono text-lg tracking-[0.3em]">
            </label>
            <button class="btn-primary min-h-0 py-2.5">{{ __('Turn on') }}</button>
        </form>
        <x-input-error :messages="$errors->twoFactor->get('code')" />
    @else
        <p class="text-sm leading-6 text-walnut dark:text-[#d4c2b9]">{{ __('Add a second step: after your password, Bookworm asks for a code from an app on your phone. Even if someone learns your password, they can’t get in.') }}</p>
        <form method="POST" action="{{ route('two-factor.enable') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm text-walnut dark:text-[#d4c2b9]">{{ __('Your password') }}
                <input type="password" name="current_password" required autocomplete="current-password" class="bw-input mt-1 block w-56 py-2 text-sm">
            </label>
            <button class="btn-primary min-h-0 py-2.5">{{ __('Set up two-step sign-in') }}</button>
        </form>
    @endif
    <x-input-error :messages="$errors->twoFactor->get('current_password')" />
</section>
