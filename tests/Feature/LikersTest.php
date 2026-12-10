<?php

use App\Models\Post;
use App\Models\User;

test('anyone who can see a post can see who liked it, newest first', function () {
    $author = User::factory()->create();
    $ada = User::factory()->create(['name' => 'Ada Lovelace', 'username' => 'ada']);
    $bo = User::factory()->create(['name' => 'Bo Reader', 'username' => 'bo']);
    $post = Post::create(['user_id' => $author->id, 'type' => 'post', 'body' => 'Sunday reading.']);
    $post->likes()->create(['user_id' => $ada->id, 'created_at' => now()->subHour()]);
    $post->likes()->create(['user_id' => $bo->id]);
    $author->following()->attach($ada->id);

    $this->actingAs($author)->get(route('feed.index'))
        ->assertSee(route('reactions.likers', ['post', $post->id]), false)
        ->assertSeeInOrder(['Liked by', 'bo', '2 likes']);

    $people = $this->actingAs($author)->getJson(route('reactions.likers', ['post', $post->id]))->assertOk()->json('people');
    expect(collect($people)->pluck('username')->all())->toBe(['bo', 'ada'])
        ->and($people[1]['following'])->toBeTrue()
        ->and($people[0]['following'])->toBeFalse();
});

test('likes on a private reader’s post stay hidden from people who can’t see it', function () {
    $author = User::factory()->create(['is_private' => true]);
    $post = Post::create(['user_id' => $author->id, 'type' => 'post', 'body' => 'Just for followers.']);

    $this->getJson(route('reactions.likers', ['post', $post->id]))->assertUnauthorized();
    $this->actingAs(User::factory()->create())->getJson(route('reactions.likers', ['post', $post->id]))->assertNotFound();
});
