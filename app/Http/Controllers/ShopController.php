<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Acorns;
use App\Support\Pro;
use App\Support\Streak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The Tree shop: spend acorns on decorations for your tree, and switch them on or off. */
class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('shop.index', [
            'balance' => (int) $user->acorns,
            'owned' => $user->decorations()->pluck('enabled', 'item'),
            'gifts' => $user->decorations()->whereNotNull('gifted_by')->with('giver')->get()->keyBy('item'),
            'friends' => $user->following()->orderBy('name')->get(['users.id', 'users.name', 'users.username']),
            'history' => $user->acornEvents()->latest('id')->take(12)->get(),
            'streak' => Acorns::streak($user),
            'packs' => Pro::acornPacks(),
            'bought' => $request->boolean('bought'),
        ]);
    }

    public function freeze(Request $request): RedirectResponse
    {
        $error = Streak::buyFreeze($request->user());

        return $error
            ? back()->withErrors(['shop' => $error])
            : back()->with('status', __('🧊 Streak freeze ready! It will cover a day you miss.'));
    }

    public function buy(Request $request, string $item): RedirectResponse
    {
        $error = Acorns::buy($request->user(), $item);
        if ($error) {
            return back()->withErrors(['shop' => $error]);
        }

        $bought = Acorns::ITEMS[$item][1] . ' ' . __(Acorns::ITEMS[$item][0]);

        return back()->with('status', __(':item added to your shelves!', ['item' => $bought]));
    }

    public function gift(Request $request, string $item): RedirectResponse
    {
        $validated = $request->validate([
            'friend_id' => ['required', 'integer', Rule::exists('user_follows', 'followed_id')->where('follower_id', $request->user()->id)],
        ], ['friend_id.required' => __('Pick a friend to give it to.')]);

        $friend = User::findOrFail($validated['friend_id']);
        $error = Acorns::gift($request->user(), $friend, $item);

        return $error
            ? back()->withErrors(['shop' => $error])
            : back()->with('status', __('🎁 Sent! :name just got the :item.', ['name' => $friend->name, 'item' => __(Acorns::ITEMS[$item][0])]));
    }

    public function toggle(Request $request, string $item): RedirectResponse
    {
        $decoration = $request->user()->decorations()->where('item', $item)->firstOrFail();
        $decoration->update(['enabled' => ! $decoration->enabled]);

        return back()->with('status', __($decoration->enabled ? ':item is on your shelf.' : ':item is put away for now.', ['item' => __(Acorns::ITEMS[$item][0])]));
    }
}
