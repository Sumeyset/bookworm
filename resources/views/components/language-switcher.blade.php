@props(['tone' => 'dark'])
{{-- Pick Bookworm's language. Works signed in (saved on the account) and signed out (for this visit). --}}
<form method="POST" action="{{ route('locale.switch') }}" {{ $attributes->class(['lang-switch', 'lang-switch--light' => $tone === 'light']) }}>
    @csrf
    <label class="lang-switch__label">
        <span aria-hidden="true">🌐</span>
        <span class="sr-only">{{ __('Language') }}</span>
        <select name="locale" onchange="this.form.submit()" aria-label="{{ __('Language') }}">
            @foreach (config('app.locales') as $code => $name)
                <option value="{{ $code }}" @selected(app()->getLocale() === $code) lang="{{ $code }}">{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <noscript><button class="underline">{{ __('Change') }}</button></noscript>
</form>
