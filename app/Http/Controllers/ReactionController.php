<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Review;
use App\Models\User;
use App\Notifications\BookwormNotification;
use App\Support\Mentions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Likes and comments on posts and reviews. */
class ReactionController extends Controller
{
    public function like(Request $request, string $type, int $id): JsonResponse|RedirectResponse
    {
        $item = $this->resolve($type, $id);
        $user = $request->user();
        abort_unless($item->user?->visibleTo($user) ?? true, 404);

        $existing = $item->likes()->where('user_id', $user->id)->first();
        if ($existing) {
            $existing->delete();
        } else {
            $item->likes()->create(['user_id' => $user->id]);
            BookwormNotification::send($item->user, 'like', fn () => __(':name liked your :thing.', ['name' => $user->name, 'thing' => __($this->noun($item))]), $this->url($item), $user);
        }

        $count = $item->likes()->count();

        if ($request->expectsJson()) {
            return response()->json(['liked' => ! $existing, 'count' => $count]);
        }

        return back();
    }

    /** Who liked a post or review, newest first (what you see when you tap "N likes"). */
    public function likers(Request $request, string $type, int $id): JsonResponse
    {
        $item = $this->resolve($type, $id);
        $viewer = $request->user();
        abort_unless($item->user?->visibleTo($viewer) ?? true, 404);

        $people = User::query()
            ->join('likes', 'likes.user_id', '=', 'users.id')
            ->where('likes.likeable_type', $item->getMorphClass())
            ->where('likes.likeable_id', $item->id)
            ->whereNull('users.suspended_at')
            ->whereNotIn('users.id', $viewer->blockedWithIds())
            ->orderByDesc('likes.created_at')->orderByDesc('likes.id')
            ->limit(200)
            ->get(['users.*']);
        $following = $viewer->following()->whereIn('users.id', $people->pluck('id'))->pluck('users.id')->flip();

        return response()->json(['people' => $people->map(fn (User $person) => [
            'name' => $person->name,
            'username' => $person->username,
            'photo' => $person->profile_photo_url,
            'url' => route('users.show', $person->username),
            'following' => $following->has($person->id),
            'me' => $person->is($viewer),
        ])->values()]);
    }

    public function comment(Request $request, string $type, int $id): RedirectResponse
    {
        $item = $this->resolve($type, $id);
        $validated = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $user = $request->user();
        abort_unless($item->user?->visibleTo($user) ?? true, 404);

        $comment = $item->comments()->create(['user_id' => $user->id, 'body' => trim($validated['body']), 'is_spoiler' => $request->boolean('spoiler')]);
        BookwormNotification::send($item->user, 'comment', fn () => __(':name replied to your :thing: “:reply”', ['name' => $user->name, 'thing' => __($this->noun($item)), 'reply' => str($comment->body)->limit(60)]), $this->url($item), $user);
        if ($item->user) {
            Mentions::notify($comment->body, $user, $item->user, fn (User $author) => __(':name mentioned you in a reply: “:reply”', ['name' => $author->name, 'reply' => str($comment->body)->limit(60)]), $this->url($item), [$item->user->id]);
        }

        return redirect()->to(url()->previous() . '#' . $type . '-' . $id)->with('status', __('Reply posted.'));
    }

    public function destroyComment(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 403);
        $comment->delete();

        return back()->with('status', __('Reply deleted.'));
    }

    private function resolve(string $type, int $id): Post|Review
    {
        $class = Relation::getMorphedModel($type);
        abort_unless(in_array($class, [Post::class, Review::class], true), 404);

        return $class::with('user')->findOrFail($id);
    }

    private function noun(Model $item): string
    {
        return $item instanceof Review ? 'review' : ($item->type === 'quote' ? 'quote' : 'post');
    }

    private function url(Model $item): string
    {
        if ($item instanceof Post) {
            return route('posts.show', $item);
        }

        return route('feed.index') . '#' . $item->getMorphClass() . '-' . $item->getKey();
    }
}
