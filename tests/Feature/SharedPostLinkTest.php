<?php

use App\Models\Post;
use App\Models\User;

test('a shared post link opens for visitors who are not signed in, with a proper link preview', function () {
    $author = User::factory()->create(['name' => 'Nora Reed']);
    $post = Post::create(['user_id' => $author->id, 'type' => 'quote', 'quote_text' => 'Every book is a door & a window.', 'body' => 'This one stayed with me.']);

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('Every book is a door &amp; a window.', false)
        ->assertSee('<meta property="og:description" content="“Every book is a door &amp; a window.”">', false)
        ->assertSee('it’s free')
        ->assertDontSee(route('reactions.comment', ['post', $post->id]), false)
        ->assertDontSee('data-send-post', false);
});

test('a private reader’s post asks visitors to log in instead', function () {
    $author = User::factory()->create(['is_private' => true]);
    $post = Post::create(['user_id' => $author->id, 'type' => 'post', 'body' => 'Only for followers.']);

    $this->get(route('posts.show', $post))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('posts.show', $post))->assertNotFound();
});
