<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Suspensions are never silent: the reader is told why, and how to appeal. */
class Moderation
{
    public static function suspend(User $user, string $reason): void
    {
        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();
        self::email($user, 'Your Bookworm account is suspended',
            "Hello {$user->name},\n\nYour Bookworm account (@{$user->username}) has been suspended.\n\nReason: {$reason}\n\n"
            . 'If you think this is a mistake, you can appeal here: ' . route('help.show', ['topic' => 'appeal']) . "\n"
            . "Your books, notes and reviews are kept safe while we look at it.\n\n— The Bookworm team");
    }

    public static function unsuspend(User $user): void
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        self::email($user, 'Your Bookworm account is back', "Hello {$user->name},\n\nYour Bookworm account is active again. Welcome back!\n\n— The Bookworm team");
    }

    public static function email(?User $user, string $subject, string $text, ?string $to = null): void
    {
        $to ??= $user?->email;
        if (! $to) {
            return;
        }
        // Sent in the background: a slow or broken mail server never slows a page down,
        // and failed sends are retried by the queue.
        try {
            dispatch(fn () => Mail::raw($text, fn ($message) => $message->to($to)->subject($subject)));
        } catch (Throwable $e) {
            report($e); // never block moderation because email is down
        }
    }
}
