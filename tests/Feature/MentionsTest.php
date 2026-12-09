<?php

use App\Models\Post;
use App\Models\User;
use App\Support\Mentions;

test('tags are found in text, but not inside email addresses', function () {
    expect(Mentions::usernames('Thanks @Ada and @sam_k! Mail me at me@example.com, @ada again.'))
        ->toBe(['ada', 'sam_k']);
});

test('a tagged reader is notified about a post and the tag links to their shelf', function () {
    $author = User::factory()->create(['username' => 'writer']);
    $ada = User::factory()->create(['username' => 'ada']);

    $this->actingAs($author)->post(route('posts.store'), ['type' => 'post', 'body' => 'Reading with @ada and @nobody tonight'])
        ->assertSessionHasNoErrors();

    $notice = $ada->notifications()->firstOrFail();
    expect($notice->data['kind'])->toBe('mention')
        ->and($notice->data['message'])->toContain('mentioned you in a post')
        ->and($notice->data['url'])->toBe(route('posts.show', Post::firstOrFail()));

    $this->get(route('feed.index'))
        ->assertSee('<a href="' . route('users.show', 'ada') . '" class="bw-mention">@ada</a>', false)
        ->assertDontSee('class="bw-mention">@nobody', false);
});

test('a tag in a reply notifies the tagged reader, not the post owner twice', function () {
    $owner = User::factory()->create(['username' => 'owner']);
    $replier = User::factory()->create();
    $friend = User::factory()->create(['username' => 'friend']);
    $post = Post::create(['user_id' => $owner->id, 'type' => 'post', 'body' => 'Finished it!']);

    $this->actingAs($replier)->post(route('reactions.comment', ['post', $post->id]), ['body' => '@friend @owner you have to read this']);

    expect($friend->notifications()->first()->data['kind'])->toBe('mention')
        ->and($owner->notifications()->count())->toBe(1)
        ->and($owner->notifications()->first()->data['kind'])->toBe('comment');
});

test('nobody is notified about tagging themselves, and a private post stays private', function () {
    $author = User::factory()->create(['username' => 'quiet', 'is_private' => true]);
    $stranger = User::factory()->create(['username' => 'stranger']);

    $this->actingAs($author)->post(route('posts.store'), ['type' => 'post', 'body' => 'Note to self @quiet, and hi @stranger']);

    expect($author->notifications()->count())->toBe(0)
        ->and($stranger->notifications()->count())->toBe(0);
});

test('tags are escaped like the rest of the text', function () {
    User::factory()->create(['username' => 'ada']);

    expect((string) Mentions::render('<b>hi</b> @ada'))
        ->toBe('&lt;b&gt;hi&lt;/b&gt; <a href="' . route('users.show', 'ada') . '" class="bw-mention">@ada</a>');
});

test('a bare @ suggests the readers you follow', function () {
    $me = User::factory()->create();
    $friend = User::factory()->create(['username' => 'friend']);
    User::factory()->create(['username' => 'stranger']);
    $me->following()->attach($friend);

    $this->actingAs($me)->getJson(route('users.suggest', ['following' => 1]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.username', 'friend')
        ->assertJsonPath('0.following', true);

    $this->actingAs($me)->getJson(route('users.suggest'))->assertExactJson([]);
});
