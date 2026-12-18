<?php

namespace App\Http\Controllers;

use App\Support\Pro;
use App\Support\ShelfStyle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Saves which shelf style (tree theme or bookcase) the reader picked. */
class ShelfStyleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['style' => ['required', 'string', Rule::in(ShelfStyle::keys())]]);
        if (! ShelfStyle::available($validated['style'])) {
            return back()->with('status', __('The Christmas tree shelf is packed away until December.'));
        }
        if (ShelfStyle::isPro($validated['style']) && $request->user()->shelf_style !== $validated['style'] && Pro::locked($request->user())) {
            return redirect()->route('pro.show')->with('status', __('The :style is a Bookworm Pro shelf ✦', ['style' => __(ShelfStyle::STYLES[$validated['style']][0])]));
        }
        $request->user()->forceFill(['shelf_style' => $validated['style']])->save();

        return redirect()->to(route('users.show', $request->user()->username) . '#bookshelf')
            ->with('status', __('Your shelf is now “:style”.', ['style' => __(ShelfStyle::STYLES[$validated['style']][0])]));
    }
}
