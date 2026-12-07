<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\BookwormNotification;
use Illuminate\Http\Request;

/** "New sign-in to your account": a notice (and email) the first time a browser/device signs in. */
class SignInAlerts
{
    public static function check(User $user, Request $request): void
    {
        $agent = (string) $request->userAgent();
        // A device = its browser and system (not the exact version) — so updates don't count as "new".
        $fingerprint = hash('sha256', self::describe($agent));
        $known = $user->known_devices ?? [];
        if (in_array($fingerprint, $known, true)) {
            return;
        }
        $user->forceFill(['known_devices' => array_slice(array_merge([$fingerprint], $known), 0, 15)])->save();
        if ($known === []) {
            return; // the very first sign-in isn't news
        }
        $where = self::describe($agent);
        $when = now($user->timezone ?: config('app.timezone'))->locale($user->locale ?: config('app.locale'))->translatedFormat('j M Y, H:i');
        BookwormNotification::send($user, 'security', fn () => __('🔐 New sign-in on :where (:when). Not you? Change your password and sign out other devices in Settings.', ['where' => $where, 'when' => $when]), route('profile.edit'));
        Moderation::email($user, 'New sign-in to your Bookworm account',
            "Hello {$user->name},\n\nYour Bookworm account was just used to sign in on a new device:\n\n{$where}\n{$when}\nIP address: {$request->ip()}\n\n"
            . "If this was you, you can ignore this email.\nIf not, change your password now and sign out other devices: " . route('profile.edit') . "\n\n— The Bookworm team");
    }

    /** "Chrome on Windows", "Safari on iPhone"… */
    public static function describe(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'a browser',
        };
        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'an unknown device',
        };

        return "{$browser} on {$system}";
    }
}
