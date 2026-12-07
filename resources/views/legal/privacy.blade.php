<x-legal-page :title="__('Privacy')" updated="27 November 2026">
    <p class="legal-text__lead">{{ __('Bookworm is a place for your reading life. We collect only what we need to run it, we never sell your data, and you can delete everything at any time.') }}</p>

    <h2>{{ __('What we store') }}</h2>
    <ul>
        <li><b>{{ __('Your account:') }}</b> {{ __('name, username, email address, password (stored scrambled, never readable), profile photo and bio.') }}</li>
        <li><b>{{ __('Your reading:') }}</b> {{ __('the books on your shelves, progress, ratings, reviews, notes, highlights, reading sessions, streaks, badges and decorations.') }}</li>
        <li><b>{{ __('What you share:') }}</b> {{ __('posts, photos, comments, quotes, club and buddy-read messages, sticky notes and direct messages.') }}</li>
        <li><b>{{ __('Files you upload:') }}</b> {{ __('PDFs and EPUBs you add to a book are private to you. Nobody else can open them.') }}</li>
    </ul>

    <h2>{{ __('Who can see what') }}</h2>
    <p>{{ __('Your profile and shelf are visible to other readers unless you make your account private, in which case only followers you approve can see them. You can hide your reading activity, block readers and report anything that breaks the rules in') }} <a href="{{ route('profile.edit') }}">{{ __('Settings') }}</a>{{ __('. Private notes and uploaded files are only ever visible to you.') }}</p>

    <h2>{{ __('Services we use') }}</h2>
    <ul>
        <li><b>Open Library</b> {{ __('for book details and covers.') }}</li>
        <li><b>{{ __('Barnaby, our reading assistant,') }}</b> {{ __('uses Google Gemini or Groq. When you ask Barnaby something, your question and relevant book titles from your shelf are sent to answer it. Direct messages are never sent to Barnaby.') }}</li>
        <li><b>Stripe</b> {{ __('handles Bookworm Pro payments. We never see or store your card details.') }}</li>
        <li><b>{{ __('An email provider') }}</b> {{ __('delivers password resets and, if you keep it on, the weekly email.') }}</li>
        <li><b>{{ __('Your browser’s push service') }}</b> {{ __('delivers notifications if you turn them on.') }}</li>
    </ul>

    <h2>{{ __('Cookies and storage') }}</h2>
    <p>{{ __('We use one cookie to keep you signed in and protect forms, and your browser remembers small preferences like dark mode. If you choose “Use my location” for the window view, your rough location (about 10 km) is kept only in your browser and never sent to us. There are no advertising or tracking cookies.') }}</p>

    <h2>{{ __('Your choices') }}</h2>
    <ul>
        <li>{{ __('Download everything you’ve added (Settings → Your data), or bring your books from another app with the import tool.') }}</li>
        <li>{{ __('Turn off the weekly email with one click, or in Settings.') }}</li>
        <li>{{ __('Sign out of other devices in Settings.') }}</li>
        <li><b>{{ __('Delete your account') }}</b> {{ __('in Settings. Your shelf, notes, uploads and messages are removed permanently.') }}</li>
    </ul>
</x-legal-page>
