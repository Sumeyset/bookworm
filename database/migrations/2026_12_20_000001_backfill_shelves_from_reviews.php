<?php

use App\Models\User;
use App\Support\Acorns;
use App\Support\FriendActivity;
use Illuminate\Database\Migrations\Migration;

/**
 * Older accounts rated books before shelves existed. This used to be patched up
 * the first time someone opened their profile (a write during a GET request);
 * now it happens once, here.
 */
return new class extends Migration
{
    public function up(): void
    {
        FriendActivity::$quiet = true;
        Acorns::$quiet = true;

        User::query()
            ->whereHas('reviews')
            ->whereDoesntHave('shelfItems')
            ->lazyById(100)
            ->each(function (User $user) {
                $user->reviews()->orderBy('created_at')->get()->each(
                    fn ($review) => $user->shelfItems()->firstOrCreate(
                        ['book_id' => $review->book_id],
                        ['status' => 'read', 'read_at' => $review->updated_at],
                    ),
                );
            });

        FriendActivity::$quiet = false;
        Acorns::$quiet = false;
    }

    public function down(): void
    {
        // Nothing to undo: the shelf items are the reader's own data now.
    }
};
