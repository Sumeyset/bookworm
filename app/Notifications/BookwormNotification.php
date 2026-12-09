<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Push;
use Closure;
use Illuminate\Notifications\Notification;

/**
 * One notification type for everything in the bell menu: new followers,
 * likes, comments, buddy reads, goal milestones, and what the readers you follow are
 * reading (started, finished, rated, reviewed — see App\Support\FriendActivity).
 */
class BookwormNotification extends Notification
{
    public function __construct(
        public string $kind,
        public string $message,
        public string $url,
        public ?User $actor = null,
        public ?string $key = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'message' => $this->message,
            'url' => $this->url,
            'actor_name' => $this->actor?->name,
            'actor_username' => $this->actor?->username,
            'actor_photo' => $this->actor?->profile_photo_url,
            'key' => $this->key,
        ];
    }

    /** Send unless the recipient is the one who did the thing. */
    /** Groups readers can switch off in Settings: group => [label, kinds]. Reports and account notices always go through. */
    public const GROUPS = [
        // Labels are English keys: show them with __().
        'likes' => ['Likes on my posts', ['like']],
        'comments' => ['Replies and sticky notes', ['comment', 'note', 'mention']],
        'follows' => ['New followers and follow requests', ['follow']],
        'friends' => ['Friends starting, finishing or reviewing books', ['started', 'finished', 'reviewed']],
        'together' => ['Book clubs and buddy reads', ['club', 'buddy']],
        'reading' => ['My reading: streaks, goals, badges, gifts and picks', ['streak', 'goal', 'badge', 'series', 'barnaby', 'gift']],
    ];

    public static function groupOf(string $kind): ?string
    {
        foreach (self::GROUPS as $group => [, $kinds]) {
            if (in_array($kind, $kinds, true)) {
                return $group;
            }
        }

        return null;
    }

    /** Tell every admin (new reports, help requests). */
    public static function toAdmins(string|Closure $message, string $url): void
    {
        User::where('is_admin', true)->get()->each(fn (User $admin) => self::send($admin, 'report', $message, $url));
    }

    /**
     * The message is stored as text, so write it in the recipient's language: pass a closure
     * (fn () => __('…', [...])) and it runs with the recipient's locale switched on.
     */
    public static function send(?User $to, string $kind, string|Closure $message, string $url, ?User $actor = null): void
    {
        if (! $to || ! $to->wantsNotification($kind) || ($actor && $to->is($actor)) || ($actor && $to->isBlockedWith($actor))) {
            return;
        }

        $message = self::inLocaleOf($to, $message);

        $to->notify(new self($kind, $message, $url, $actor));
        // Push services can be slow: talk to them from the queue, not during the reader's request.
        dispatch(fn () => Push::toUser($to, 'Bookworm', $message, $url, $kind));
    }

    /** Run $message (if it is a closure) in the reader's own language and return the text. */
    public static function inLocaleOf(?User $user, string|Closure $message): string
    {
        if (is_string($message)) {
            return $message;
        }

        $previous = app()->getLocale();
        app()->setLocale($user?->locale ?: config('app.locale'));

        try {
            return $message();
        } finally {
            app()->setLocale($previous);
        }
    }
}
