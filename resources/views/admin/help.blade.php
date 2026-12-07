<x-app-layout>
    <x-slot name="title">{{ __('Help inbox · Bookworm admin') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Admin')" :title="__('Help inbox')" :subtitle="__('Questions, bug reports and appeals. Replies go to the reader by email (and in the app).')" />
    </x-slot>
    <div class="page-section space-y-5">
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Status') }}">
            <a href="{{ route('admin.index') }}" class="bw-chip">{{ __('← Dashboard') }}</a>
            @foreach (['open' => __('Open'), 'answered' => __('Answered'), 'closed' => __('Closed')] as $key => $label)
                <a href="{{ route('admin.help', ['status' => $key]) }}" class="bw-chip {{ $status === $key ? '!border-burgundy !bg-burgundy !text-[#FFF8EF]' : '' }}">{{ $label }} · {{ $counts[$key] ?? 0 }}</a>
            @endforeach
        </nav>
        @if (session('status'))<p class="rounded-2xl bg-sage/15 px-4 py-3 text-sm font-semibold" role="status">{{ session('status') }}</p>@endif

        @forelse ($tickets as $ticket)
            <article class="bw-card p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-tan">{{ __(\App\Models\SupportTicket::TOPICS[$ticket->topic] ?? $ticket->topic) }} · {{ $ticket->created_at->diffForHumans() }}</p>
                <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">
                    {{ __('From :who', ['who' => $ticket->user ? $ticket->user->name . ' (@' . $ticket->user->username . ')' : __('a visitor')]) }} · {{ $ticket->email }}
                    @if ($ticket->user?->suspended_at) · <b class="text-red-700 dark:text-red-300">{{ __('suspended: :reason', ['reason' => $ticket->user->suspension_reason ?? __('no reason saved')]) }}</b>@endif
                </p>
                <p class="mt-3 whitespace-pre-line rounded-2xl bg-parchment/70 px-4 py-3 text-sm text-ink dark:bg-white/5 dark:text-[#F4E9E2]">{{ $ticket->body }}</p>
                @if ($ticket->reply)<p class="mt-2 whitespace-pre-line text-sm text-walnut dark:text-[#d4c2b9]"><b>{{ __('Replied :when:', ['when' => $ticket->replied_at?->diffForHumans()]) }}</b> {{ $ticket->reply }}</p>@endif
                <form method="POST" action="{{ route('admin.help.reply', $ticket) }}" class="mt-3 space-y-2">
                    @csrf
                    <label class="sr-only" for="reply-{{ $ticket->id }}">{{ __('Reply') }}</label>
                    <textarea id="reply-{{ $ticket->id }}" name="reply" rows="3" class="bw-input w-full text-sm" placeholder="{{ __('Write a reply…') }}"></textarea>
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <button class="btn-primary min-h-0 py-2">{{ __('Send') }}</button>
                        <label class="flex items-center gap-2"><input type="checkbox" name="close" value="1" class="rounded border-warmborder text-burgundy"> {{ __('Close') }}</label>
                        @if ($ticket->user?->suspended_at)
                            <label class="flex items-center gap-2"><input type="checkbox" name="unsuspend" value="1" class="rounded border-warmborder text-burgundy"> {{ __('Lift the suspension') }}</label>
                        @endif
                    </div>
                </form>
            </article>
        @empty
            <x-empty-state :title="__('All caught up')" :message="__('No messages here.')" />
        @endforelse
        {{ $tickets->links() }}
    </div>
</x-app-layout>
