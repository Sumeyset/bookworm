<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\BookwormNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Blocking, follow requests and privacy settings. */
class SafetyController extends Controller
{
    public function block(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        abort_if($me->is($user), 422);

        DB::transaction(function () use ($me, $user) {
            $me->blockedUsers()->syncWithoutDetaching([$user->id]);
            // A block ends following and follow requests both ways.
            $me->following()->detach($user->id);
            $user->following()->detach($me->id);
            $me->sentFollowRequests()->detach($user->id);
            $user->sentFollowRequests()->detach($me->id);
        });

        return to_route('feed.index')->with('status', __('@:username is blocked. They can’t see your profile, follow you or message you.', ['username' => $user->username]));
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        $request->user()->blockedUsers()->detach($user->id);

        return back()->with('status', __('@:username is unblocked.', ['username' => $user->username]));
    }

    public function requests(Request $request): View
    {
        return view('users.follow-requests', [
            'requests' => $request->user()->followRequests()->orderByDesc('follow_requests.created_at')->get(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->followRequests()->where('users.id', $user->id)->exists(), 404);
        $me->followRequests()->detach($user->id);
        $user->following()->syncWithoutDetaching([$me->id]);
        BookwormNotification::send($user, 'follow', fn () => __(':name accepted your follow request.', ['name' => $me->name]), route('users.show', $me->username), $me);

        return back()->with('status', __('@:username can now see your reading life.', ['username' => $user->username]));
    }

    public function decline(Request $request, User $user): RedirectResponse
    {
        $request->user()->followRequests()->detach($user->id);

        return back()->with('status', __('Request declined.'));
    }

    public function privacy(Request $request): RedirectResponse
    {
        $me = $request->user();
        $request->validate(['muted_words' => ['nullable', 'string', 'max:1000']]);
        $wasPrivate = $me->is_private;
        // Words and topics to hide from the feed (comma or line separated, up to 30).
        $muted = collect(preg_split('/[,\n]+/', (string) $request->input('muted_words')))
            ->map(fn ($w) => mb_strtolower(trim($w)))->filter(fn ($w) => mb_strlen($w) >= 2)->unique()->take(30)->values()->all();
        $me->forceFill([
            'muted_words' => $muted ?: null,
            'is_private' => $request->boolean('is_private'),
            'hide_activity' => $request->boolean('hide_activity'),
            // A private account doesn't keep a public link.
            'is_public' => $request->boolean('is_private') ? false : (bool) $me->is_public,
        ])->save();

        // Going public again: everyone waiting gets in.
        if ($wasPrivate && ! $me->is_private) {
            $me->followRequests()->get()->each(fn (User $requester) => $requester->following()->syncWithoutDetaching([$me->id]));
            $me->followRequests()->detach();
        }

        return back()->with('status', 'privacy-updated');
    }
}
