<?php

use App\Models\Book;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Review;
use App\Models\User;

test('a post, reply and review can be marked as spoilers when written', function () {
    $writer = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-SPOIL-1', 'title' => 'The Twist']);

    $this->actingAs($writer)->post(route('posts.store'), ['type' => 'post', 'body' => 'The butler did it.', 'book_id' => $book->id, 'spoiler' => '1']);
    $post = Post::firstOrFail();
    expect($post->is_spoiler)->toBeTrue();

    $this->post(route('reactions.comment', ['post', $post->id]), ['body' => 'And the dog knew!', 'spoiler' => '1']);
    expect(Comment::firstOrFail()->is_spoiler)->toBeTrue();

    $this->post(route('reviews.store', $book), ['rating' => 4, 'body' => 'The ending is a dream.', 'spoiler' => '1']);
    expect(Review::firstOrFail()->is_spoiler)->toBeTrue();

    $this->post(route('reviews.store', $book), ['rating' => 4, 'body' => 'Lovely book.']);
    expect(Review::firstOrFail()->is_spoiler)->toBeFalse();
});

test('other readers see spoilers covered, the writer sees them with a tag', function () {
    $writer = User::factory()->create();
    $reader = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-SPOIL-2', 'title' => 'The Twist']);
    $book->reviews()->create(['user_id' => $writer->id, 'rating' => 5, 'body' => 'Everyone was a ghost.', 'is_spoiler' => true]);

    $this->actingAs($reader)->get(route('books.show', $book))
        ->assertSee('bw-spoiler__veil', false)
        ->assertSee('Everyone was a ghost.');

    $this->actingAs($writer)->get(route('books.show', $book))
        ->assertDontSee('bw-spoiler__veil', false)
        ->assertSee('bw-spoiler-tag', false);
});

test('writers and post owners can mark replies as spoilers later, others cannot', function () {
    $owner = User::factory()->create();
    $replier = User::factory()->create();
    $stranger = User::factory()->create();
    $post = Post::create(['user_id' => $owner->id, 'type' => 'post', 'body' => 'Finished it!']);
    $comment = $post->comments()->create(['user_id' => $replier->id, 'body' => 'She dies at the end.']);

    $this->actingAs($stranger)->patch(route('spoiler.toggle', ['comment', $comment->id]))->assertForbidden();
    $this->actingAs($stranger)->patch(route('spoiler.toggle', ['post', $post->id]))->assertForbidden();

    $this->actingAs($owner)->patch(route('spoiler.toggle', ['comment', $comment->id]))->assertRedirect();
    expect($comment->fresh()->is_spoiler)->toBeTrue();

    $this->actingAs($replier)->patch(route('spoiler.toggle', ['comment', $comment->id]));
    expect($comment->fresh()->is_spoiler)->toBeFalse();

    $this->actingAs($owner)->patch(route('spoiler.toggle', ['post', $post->id]));
    expect($post->fresh()->is_spoiler)->toBeTrue();
});
