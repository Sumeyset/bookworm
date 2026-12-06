<?php

namespace App\Http\Controllers;

use App\Notifications\BookwormNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Settings beyond the profile form: reading reminders (and privacy). */
class SettingsController extends Controller
{
    public function reminders(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'streak_reminder' => ['nullable', 'boolean'],
            'reminder_hour' => ['required', 'integer', 'between:0,23'],
            'timezone' => ['nullable', 'timezone:all'],
            'notify' => ['nullable', 'array'],
            'notify.*' => [Rule::in(array_keys(BookwormNotification::GROUPS))],
        ]);
        // Every group left unticked is muted.
        $muted = array_values(array_diff(array_keys(BookwormNotification::GROUPS), $validated['notify'] ?? []));

        $request->user()->forceFill([
            'streak_reminder' => $request->boolean('streak_reminder'),
            'weekly_email' => $request->boolean('weekly_email'),
            'reminder_hour' => (int) $validated['reminder_hour'],
            'timezone' => $validated['timezone'] ?? $request->user()->timezone,
            'muted_notifications' => $muted ?: null,
        ])->save();

        return back()->with('status', 'reminders-updated');
    }

    /** The browser tells us the reader's time zone, so their reading days follow their own midnight. */
    public function timezone(Request $request): JsonResponse
    {
        $validated = $request->validate(['timezone' => ['required', 'timezone:all']]);
        // Ignore "UTC" from privacy-protecting browsers when a real zone is already known.
        if ($validated['timezone'] !== 'UTC' || ! $request->user()->timezone) {
            $request->user()->forceFill(['timezone' => $validated['timezone']])->save();
        }

        return response()->json(['timezone' => $request->user()->timezone]);
    }
}
