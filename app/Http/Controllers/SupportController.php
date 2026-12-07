<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Notifications\BookwormNotification;
use App\Support\AdminLog;
use App\Support\Moderation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Help & feedback: anyone can write (even when locked out); a real person answers. */
class SupportController extends Controller
{
    public function show(Request $request): View
    {
        return view('help.show', [
            'topic' => array_key_exists((string) $request->query('topic'), SupportTicket::TOPICS) ? $request->query('topic') : null,
            'tickets' => $request->user() ? SupportTicket::where('user_id', $request->user()->id)->latest()->take(10)->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'email' => [$user ? 'nullable' : 'required', 'email', 'max:255'],
            'topic' => ['required', Rule::in(array_keys(SupportTicket::TOPICS))],
            'body' => ['required', 'string', 'min:10', 'max:4000'],
            'website' => ['prohibited'], // a hidden field only spam bots fill in
        ], ['body.min' => __('Tell us a little more (at least 10 characters) so we can help.')]);

        $ticket = SupportTicket::create([
            'user_id' => $user?->id,
            'email' => $user?->email ?? $validated['email'],
            'topic' => $validated['topic'],
            'body' => trim($validated['body']),
        ]);

        BookwormNotification::toAdmins(fn () => __('📮 New help request: :topic.', ['topic' => __(SupportTicket::TOPICS[$ticket->topic])]), route('admin.help'));

        return back()->with('status', __('Thanks — we got your message and will reply to :email (usually within a day or two).', ['email' => $ticket->email]));
    }

    /* ---------------- admin ---------------- */

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['open', 'answered', 'closed'], true) ? $request->query('status') : 'open';

        return view('admin.help', [
            'tickets' => SupportTicket::with('user:id,name,username,suspended_at,suspension_reason')->where('status', $status)->oldest()->paginate(30)->withQueryString(),
            'status' => $status,
            'counts' => SupportTicket::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'reply' => ['nullable', 'string', 'max:4000'],
            'close' => ['nullable', 'boolean'],
            'unsuspend' => ['nullable', 'boolean'],
        ]);
        if (filled($validated['reply'] ?? null)) {
            $ticket->forceFill(['reply' => trim($validated['reply']), 'replied_by' => $request->user()->id, 'replied_at' => now(), 'status' => 'answered'])->save();
            Moderation::email($ticket->user, 'Re: your message to Bookworm', $ticket->reply . "\n\n— The Bookworm team\n\n> " . str_replace("\n", "\n> ", $ticket->body), $ticket->email);
            if ($ticket->user && ! $ticket->user->suspended_at) {
                BookwormNotification::send($ticket->user, 'support', fn () => __('📮 We replied to your message: “:reply”', ['reply' => str($ticket->reply)->limit(90)]), route('help.show'));
            }
        }
        if ($request->boolean('unsuspend') && $ticket->user?->suspended_at) {
            Moderation::unsuspend($ticket->user);
        }
        AdminLog::record('help reply', 'ticket #' . $ticket->id, trim(($request->boolean('unsuspend') ? 'lifted suspension · ' : '') . ($request->boolean('close') ? 'closed' : '')) ?: null);
        if ($request->boolean('close')) {
            $ticket->forceFill(['status' => 'closed'])->save();
        }

        return back()->with('status', __('Saved.'));
    }
}
