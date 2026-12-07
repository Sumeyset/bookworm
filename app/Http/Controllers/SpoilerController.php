<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mark (or unmark) a reply, review or post as a spoiler after it was written.
 * The writer can always do it; the owner of a post or review can also mark the replies under it.
 */
class SpoilerController extends Controller
{
    public function __invoke(Request $request, string $type, int $id): RedirectResponse|JsonResponse
    {
        $item = match ($type) {
            'comment' => Comment::with('commentable')->findOrFail($id),
            'review' => Review::findOrFail($id),
            'post' => Post::findOrFail($id),
        };
        $user = $request->user();
        $allowed = $item->user_id === $user->id
            || ($item instanceof Comment && $item->commentable?->user_id === $user->id);
        abort_unless($allowed, 403);

        $item->forceFill(['is_spoiler' => ! $item->is_spoiler])->save();
        $message = $item->is_spoiler ? __('Marked as a spoiler.') : __('No longer marked as a spoiler.');

        if ($request->expectsJson()) {
            return response()->json(['spoiler' => $item->is_spoiler, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
