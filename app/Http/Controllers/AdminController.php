<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Post;
use App\Models\ReadingSession;
use App\Models\Report;
use App\Models\User;
use App\Support\AdminLog;
use App\Support\Barnaby\BarnabyClient;
use App\Support\Moderation;
use App\Support\OffsiteBackup;
use App\Support\Pro;
use App\Support\Push;
use App\Support\RecentErrors;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** One page for whoever runs Bookworm: growth, activity, reports and server health. */
class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $days = collect(range(13, 0))->map(fn ($n) => today()->subDays($n));
        $signups = User::where('created_at', '>=', $days->first())
            ->get(['created_at'])->groupBy(fn ($u) => $u->created_at->toDateString())->map->count();
        $readers = ReadingSession::where('read_on', '>=', $days->first()->toDateString())
            ->get(['read_on', 'user_id'])->groupBy(fn ($s) => Carbon::parse($s->read_on)->toDateString())->map(fn ($g) => $g->pluck('user_id')->unique()->count());

        $chart = $days->map(fn (Carbon $day) => [
            'label' => $day->translatedFormat('D j'),
            'signups' => (int) ($signups[$day->toDateString()] ?? 0),
            'readers' => (int) ($readers[$day->toDateString()] ?? 0),
        ]);

        $search = trim((string) $request->query('q'));

        return view('admin.index', [
            'stats' => [
                [__('Readers'), User::count(), __('+:count this week', ['count' => User::where('created_at', '>=', now()->subWeek())->count()])],
                [__('Active this week'), ReadingSession::where('read_on', '>=', now()->subWeek()->toDateString())->distinct()->count('user_id'), __('logged reading')],
                [__('Books'), Book::count(), __(':count without spine colour', ['count' => Book::whereNull('spine_color')->count()])],
                [__('Posts'), Post::count(), __('+:count this week', ['count' => Post::where('created_at', '>=', now()->subWeek())->count()])],
                [__('Open reports'), Report::where('status', 'open')->count(), __('waiting for review')],
                [__('Pro readers'), User::where(fn ($q) => $q->where('pro_until', '>', now())->orWhere('pro_gifted_until', '>', now()))->count(), Pro::configured() ? __(':provider connected', ['provider' => ucfirst(Pro::provider())]) : __('payments not set up')],
            ],
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('signups'), $chart->max('readers')),
            'health' => $this->health(),
            'readerBooks' => Book::where('ol_id', 'like', 'user:%')->with('addedBy:id,name,username')->withCount('shelfItems')->latest()->take(10)->get(),
            'adminActions' => DB::table('admin_actions')->leftJoin('users', 'users.id', '=', 'admin_actions.admin_id')->orderByDesc('admin_actions.id')->limit(12)->get(['admin_actions.*', 'users.username']),
            'recentErrors' => RecentErrors::lastDay(),
            'search' => $search,
            'users' => $this->readers($search)->paginate(50)->withQueryString()->fragment('users-title'),
        ]);
    }

    /** Every reader, newest first, optionally narrowed by name, username or email. */
    private function readers(string $search)
    {
        return User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest()->orderByDesc('id');
    }

    /** Download every reader (or the current search) as a spreadsheet. */
    public function exportUsers(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('q'));
        $query = $this->readers($search);
        AdminLog::record('export readers', $search !== '' ? '“' . $search . '”' : 'all', $query->count() . ' rows');
        // A cell that starts with = + - @ could run as a formula in Excel or Sheets: keep it as text.
        $cell = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;

        return response()->streamDownload(function () use ($query, $cell) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Azerbaijani, Turkish and Russian names correctly
            fputcsv($out, ['id', 'name', 'username', 'email', 'email_verified', 'joined', 'pro', 'suspended', 'admin']);
            $query->chunk(500, function ($users) use ($out, $cell) {
                foreach ($users as $u) {
                    fputcsv($out, [$u->id, $cell($u->name), $cell($u->username), $cell($u->email), $u->email_verified_at ? 'yes' : 'no',
                        $u->created_at?->toDateTimeString(), $u->isPro() ? 'yes' : 'no', $u->suspended_at ? 'yes' : 'no', $u->is_admin ? 'yes' : 'no']);
                }
            });
            fclose($out);
        }, 'bookworm-readers-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Remove a book a reader added (fake, spam, or rude). Open Library books can't be removed here. */
    public function destroyBook(Book $book): RedirectResponse
    {
        abort_unless($book->isReaderAdded(), 422);
        $title = $book->title;
        Report::where('reportable_type', 'book')->where('reportable_id', $book->id)->where('status', 'open')
            ->update(['status' => 'actioned', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
        $book->delete();
        AdminLog::record('remove book', $title);

        return back()->with('status', '“' . $title . '” was removed from Bookworm.');
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin || $user->is($request->user()), 422);
        if ($user->suspended_at) {
            Moderation::unsuspend($user);
            AdminLog::record('unsuspend', '@' . $user->username);
        } else {
            // Never silent: the reader is told why (and how to appeal).
            $reason = trim((string) $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], ['reason.required' => __('Write the reason — the reader will see it.')])['reason']);
            Moderation::suspend($user, $reason);
            AdminLog::record('suspend', '@' . $user->username, $reason);
        }

        return back()->with('status', $user->suspended_at ? "@{$user->username} is suspended." : "@{$user->username} can sign in again.");
    }

    /** @return array<int, array{0: string, 1: bool, 2: string}> [label, ok, detail] */
    private function health(): array
    {
        try {
            DB::select('select 1');
            $db = [true, config('database.default')];
        } catch (\Throwable $e) {
            $db = [false, 'not reachable'];
        }
        $failed = rescue(fn () => DB::table('failed_jobs')->count(), 0, false);
        $pending = rescue(fn () => DB::table('jobs')->count(), 0, false);
        $free = @disk_free_space(storage_path());
        $logSize = is_file($log = storage_path('logs/laravel.log')) ? filesize($log) : 0;

        $errorCount = count(RecentErrors::lastDay());
        $lastBackup = collect(File::glob(config('backup.path') . '/bookworm_*'))->map(fn ($f) => filemtime($f))->max();
        $backupOk = $lastBackup && $lastBackup > now()->subHours(36)->getTimestamp();

        return [
            ['Database', $db[0], $db[1]],
            ['Errors (24 h)', $errorCount === 0, $errorCount === 0 ? 'none' : $errorCount . ' — see below'],
            ['Backups', $backupOk, ($lastBackup ? 'last ' . Carbon::createFromTimestamp($lastBackup)->diffForHumans() : 'none yet') . (OffsiteBackup::enabled() ? ' · copied off-server' : ' · only on this server')],
            ['Queue', $failed === 0, "{$pending} waiting · {$failed} failed"],
            ['Disk space', $free === false || $free > 1024 ** 3, $free === false ? 'unknown' : round($free / 1024 ** 3, 1) . ' GB free'],
            ['Log file', $logSize < 50 * 1024 ** 2, round($logSize / 1024 ** 2, 1) . ' MB'],
            ['Debug mode', ! config('app.debug') || app()->environment('local', 'testing'), config('app.debug') ? 'on (turn off in production)' : 'off'],
            ['HTTPS', str_starts_with((string) config('app.url'), 'https://') || app()->environment('local', 'testing'), (string) config('app.url')],
            ['Email', config('mail.default') !== 'log', config('mail.default') === 'log' ? 'writing to the log only' : config('mail.default')],
            ['Barnaby (AI)', BarnabyClient::configured(), BarnabyClient::configured() ? 'key set' : 'no API key'],
            ['Push notifications', Push::configured(), Push::configured() ? 'VAPID keys set' : 'no VAPID keys'],
            ['Payments', Pro::configured(), Pro::configured() ? ucfirst(Pro::provider()) . ' keys set' : 'no Paddle or Stripe keys'],
            ['Versions', true, 'PHP ' . PHP_VERSION . ' · Laravel ' . app()->version()],
        ];
    }
}
