<x-app-layout>
    <x-slot name="title">Admin · Bookworm</x-slot>
    <x-slot name="header">
        <x-page-header eyebrow="Admin" title="Dashboard" subtitle="How Bookworm is doing: readers, activity, reports and the server." />
    </x-slot>

    <div class="page-section space-y-6">
        @if (session('status'))
            <p class="rounded-2xl bg-sage/15 px-4 py-3 text-sm font-semibold text-ink dark:text-[#F4E9E2]" role="status">{{ session('status') }}</p>
        @endif

        <section class="admin-stats" aria-label="Key numbers">
            @foreach ($stats as [$label, $value, $note])
                <div class="bw-card admin-stat">
                    <p class="admin-stat__label">{{ $label }}</p>
                    <p class="admin-stat__value">{{ number_format($value) }}</p>
                    <p class="admin-stat__note">{{ $note }}</p>
                </div>
            @endforeach
        </section>

        <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            <section class="bw-card flex flex-col p-5" aria-labelledby="chart-title">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="chart-title" class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">Last 14 days</h2>
                    <p class="admin-legend"><span class="admin-legend__dot admin-legend__dot--signups"></span>New readers <span class="admin-legend__dot admin-legend__dot--readers"></span>Readers who logged reading</p>
                </div>
                <div class="admin-chart" role="img" aria-label="Daily new readers and active readers over the last 14 days">
                    @foreach ($chart as $day)
                        <div class="admin-chart__day" title="{{ $day['label'] }}: {{ $day['signups'] }} new, {{ $day['readers'] }} reading">
                            <div class="admin-chart__bars">
                                <span class="admin-chart__bar admin-chart__bar--signups" style="height: {{ round($day['signups'] / $chartMax * 100) }}%"></span>
                                <span class="admin-chart__bar admin-chart__bar--readers" style="height: {{ round($day['readers'] / $chartMax * 100) }}%"></span>
                            </div>
                            <span class="admin-chart__label">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="bw-card p-5" aria-labelledby="health-title">
                <h2 id="health-title" class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">Server health</h2>
                <ul class="mt-3 divide-y divide-warmborder/60 dark:divide-white/10">
                    @foreach ($health as [$label, $ok, $detail])
                        <li class="flex items-center justify-between gap-3 py-2 text-sm">
                            <span class="flex items-center gap-2 font-semibold text-ink dark:text-[#F4E9E2]"><span class="admin-dot {{ $ok ? 'admin-dot--ok' : 'admin-dot--warn' }}" aria-hidden="true"></span>{{ $label }}</span>
                            <span class="truncate text-right text-walnut dark:text-[#d4c2b9]">{{ $ok ? '' : '⚠ ' }}{{ $detail }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        @if ($readerBooks->isNotEmpty())
            <section class="bw-card p-5" aria-labelledby="reader-books-title">
                <h2 id="reader-books-title" class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">Books added by readers</h2>
                <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">The newest. Remove fake or spam books; they disappear from every shelf.</p>
                <ul class="mt-3 divide-y divide-warmborder/60 dark:divide-white/10">
                    @foreach ($readerBooks as $readerBook)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                            <span class="min-w-0">
                                <a href="{{ route('books.show', $readerBook) }}" class="font-semibold text-burgundy dark:text-[#F0A8B4]">{{ $readerBook->title }}</a>
                                <span class="text-walnut dark:text-[#d4c2b9]">{{ $readerBook->author_name ? '· ' . $readerBook->author_name : '' }}</span>
                                <span class="block text-xs text-tan">by {{ $readerBook->addedBy ? '@' . $readerBook->addedBy->username : 'a deleted account' }} · {{ $readerBook->created_at?->diffForHumans() }} · on {{ $readerBook->shelf_items_count }} {{ Str::plural('shelf', $readerBook->shelf_items_count) }}</span>
                            </span>
                            <form method="POST" action="{{ route('admin.books.destroy', $readerBook) }}" onsubmit="return confirm('Remove this book from every shelf?')">@csrf @method('DELETE')
                                <button class="btn-ghost min-h-0 py-1.5 text-xs !text-red-700 dark:!text-red-300">Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($adminActions->isNotEmpty())
            <section class="bw-card p-5" aria-labelledby="actions-title">
                <h2 id="actions-title" class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">Admin activity</h2>
                <ul class="mt-3 space-y-1.5 text-sm text-walnut dark:text-[#d4c2b9]">
                    @foreach ($adminActions as $a)
                        <li><span class="text-tan">{{ \Illuminate\Support\Carbon::parse($a->created_at)->diffForHumans() }}</span> · <b>{{ '@' . ($a->username ?? 'deleted') }}</b> {{ $a->action }} {{ $a->target }}@if ($a->details) — <span class="italic">{{ \Illuminate\Support\Str::limit($a->details, 90) }}</span>@endif</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($recentErrors)
            <section class="bw-card p-5" aria-labelledby="errors-title">
                <h2 id="errors-title" class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">Recent errors</h2>
                <p class="mt-1 text-sm text-walnut dark:text-[#d4c2b9]">The newest from the last 24 hours. Full details are in <code>storage/logs</code>.</p>
                <ul class="mt-3 space-y-2">
                    @foreach (array_slice($recentErrors, 0, 5) as $error)
                        <li class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-900 dark:bg-red-950/30 dark:text-red-200">
                            <span class="font-semibold">{{ $error['at']->diffForHumans() }}:</span> {{ $error['message'] }}
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="bw-card p-5" aria-labelledby="users-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="users-title" class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ $search !== '' ? 'Readers matching “' . $search . '”' : 'Newest readers' }}</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" action="{{ route('admin.index') }}" role="search">
                        <label for="admin-q" class="sr-only">Find a reader</label>
                        <input id="admin-q" name="q" value="{{ $search }}" placeholder="Name, username or email" class="bw-input min-h-0 py-2 text-sm">
                    </form>
                    <a href="{{ route('admin.reports') }}" class="btn-ghost min-h-0 py-2">Reports →</a>
                    <a href="{{ route('admin.bookshops') }}" class="btn-ghost min-h-0 py-2">Bookshops →</a>
                    <a href="{{ route('admin.help') }}" class="btn-ghost min-h-0 py-2">Help inbox{{ ($openHelp = \App\Models\SupportTicket::where('status', 'open')->count()) ? ' · ' . $openHelp : '' }} →</a>
                </div>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>Reader</th><th>Email</th><th>Joined</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @forelse ($users as $u)
                            <tr>
                                <td><a href="{{ route('users.show', $u->username) }}" class="font-semibold text-burgundy dark:text-[#F0A8B4]">{{ $u->name }}</a> <span class="text-tan">{{ '@' . $u->username }}</span></td>
                                <td>{{ $u->email }}@if (! $u->email_verified_at) <span class="text-tan">(unverified)</span>@endif</td>
                                <td>{{ $u->created_at?->diffForHumans() }}</td>
                                <td>
                                    @if ($u->is_admin) <span class="bw-chip">Admin</span> @endif
                                    @if ($u->isPro()) <span class="pro-badge">Pro</span> @endif
                                    @if ($u->suspended_at) <span class="bw-chip !text-red-700 dark:!text-red-300">Suspended</span> @endif
                                </td>
                                <td class="text-right">
                                    @unless ($u->is_admin)
                                        <form method="POST" action="{{ route('admin.users.suspend', $u) }}" @if ($u->suspended_at) onsubmit="return confirm('Lift the suspension?')" @else onsubmit="const r = prompt('Why are you suspending @{{ $u->username }}? They will see this reason.'); if (!r) return false; this.reason.value = r;" @endif>@csrf<input type="hidden" name="reason">
                                            <button class="btn-ghost min-h-0 py-1.5 text-xs">{{ $u->suspended_at ? 'Unsuspend' : 'Suspend' }}</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-walnut">No readers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
