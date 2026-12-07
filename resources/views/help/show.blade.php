<x-app-layout>
    <x-slot name="title">{{ __('Help & feedback · Bookworm') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('We’re here')" :title="__('Help & feedback')" :subtitle="__('Stuck, found a bug, or have an idea? Write to us — a real person reads every message and replies.')" />
    </x-slot>

    <div class="page-section grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="bw-card p-6 sm:p-8" aria-labelledby="write-title">
            <h2 id="write-title" class="font-serif text-2xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Write to us') }}</h2>
            @if (session('status'))
                <p class="mt-4 rounded-2xl bg-[#7f9a6a]/15 px-4 py-3 text-sm font-semibold text-[#4f6b3f] dark:text-[#b9d3a6]" role="status">{{ session('status') }}</p>
            @endif
            <form method="POST" action="{{ route('help.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="hidden" aria-hidden="true"><label>{{ __('Leave empty') }} <input name="website" tabindex="-1" autocomplete="off"></label></div>
                @guest
                    <div>
                        <x-input-label for="email" :value="__('Your email (we’ll reply here)')" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>
                @endguest
                <div>
                    <x-input-label for="topic" :value="__('What’s it about?')" />
                    <select id="topic" name="topic" class="bw-input mt-1 block w-full" required>
                        @foreach (\App\Models\SupportTicket::TOPICS as $key => $label)
                            <option value="{{ $key }}" @selected(old('topic', $topic) === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="body" :value="__('Your message')" />
                    <textarea id="body" name="body" rows="6" maxlength="4000" required class="bw-input mt-1 block w-full" placeholder="{{ __('Tell us what happened, and what you expected.') }}">{{ old('body') }}</textarea>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />
                </div>
                <button class="btn-primary">{{ __('Send') }}</button>
                <p class="text-xs text-tan dark:text-[#c7a491]">{{ auth()->check() ? __('We usually reply within a day or two, here and by email.') : __('We usually reply within a day or two by email.') }}</p>
            </form>

            @if ($tickets->isNotEmpty())
                <h3 class="mt-8 font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Your messages') }}</h3>
                <ul class="mt-3 space-y-3">
                    @foreach ($tickets as $ticket)
                        <li class="rounded-2xl border border-warmborder/70 p-4 text-sm dark:border-white/10">
                            <p class="text-xs text-tan">{{ __(\App\Models\SupportTicket::TOPICS[$ticket->topic] ?? $ticket->topic) }} · {{ $ticket->created_at->diffForHumans() }} · {{ __(ucfirst($ticket->status)) }}</p>
                            <p class="mt-1 whitespace-pre-line text-walnut dark:text-[#d4c2b9]">{{ $ticket->body }}</p>
                            @if ($ticket->reply)
                                <p class="mt-3 whitespace-pre-line rounded-xl bg-parchment/70 px-3 py-2 text-ink dark:bg-white/5 dark:text-[#F4E9E2]"><b>{{ __('Bookworm:') }}</b> {{ $ticket->reply }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <aside class="space-y-4" aria-label="{{ __('Quick answers') }}">
            @foreach ([
                ['🔑', __('The reset email never came'), __('Check spam and “Promotions”, and that it’s the address you signed up with. You can also sign in with your username. Still nothing? Write to us and we’ll sort it out.')],
                ['🛡️', __('My account was suspended'), __('We always tell you why. If you think it’s a mistake, choose “Appeal” in the form — your books and notes are kept safe while we look.')],
                ['💳', __('Cancelling Pro'), __('Open Bookworm Pro and press “Cancel subscription”. You keep Pro until the end of what you paid and are never charged again.')],
                ['📦', __('Taking my books with me'), __('Settings → Your data: download your shelf as a spreadsheet, or everything as a ZIP.')],
            ] as [$emoji, $q, $a])
                <details class="landing-faq bw-card">
                    <summary><span>{{ $emoji }} {{ $q }}</span></summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </aside>
    </div>
</x-app-layout>
