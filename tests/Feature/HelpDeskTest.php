<?php

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('readers can sign in with their username as well as their email', function () {
    $user = User::factory()->create(['username' => 'nightowl', 'password' => Hash::make('password')]);
    $this->post('/login', ['email' => '@NightOwl', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('anyone can ask for help, even when locked out; admins reply by email and in the app', function () {
    Mail::fake();
    $admin = User::factory()->create(['is_admin' => true]);
    $reader = User::factory()->create();

    $this->get(route('help.show', ['topic' => 'account']))->assertOk()->assertSee('Write to us');
    $this->post(route('help.store'), ['email' => 'locked@example.test', 'topic' => 'account', 'body' => 'The reset email never arrives.'])->assertSessionHas('status');
    $this->post(route('help.store'), ['email' => 'bot@example.test', 'topic' => 'other', 'body' => 'Buy cheap pills now!!!', 'website' => 'spam.example'])->assertSessionHasErrors('website');
    $this->actingAs($reader)->post(route('help.store'), ['topic' => 'idea', 'body' => 'Please add dark sepia mode.'])->assertSessionHas('status');
    expect(SupportTicket::count())->toBe(2)->and($admin->notifications()->count())->toBe(2);

    $ticket = SupportTicket::where('user_id', $reader->id)->first();
    $this->actingAs($reader)->post(route('admin.help.reply', $ticket), ['reply' => 'Thanks!'])->assertForbidden();
    $this->actingAs($admin)->get(route('admin.help'))->assertOk()->assertSee('Please add dark sepia mode.');
    $this->actingAs($admin)->post(route('admin.help.reply', $ticket), ['reply' => 'Great idea — it’s on the list.'])->assertRedirect();
    expect($ticket->fresh()->status)->toBe('answered')
        ->and($reader->notifications()->where('data->kind', 'support')->count())->toBe(1);
    $this->actingAs($reader)->get(route('help.show'))->assertSee('Great idea — it’s on the list.');
});

test('suspensions always come with a reason the reader sees, and can be appealed and lifted', function () {
    Mail::fake();
    $admin = User::factory()->create(['is_admin' => true]);
    $reader = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($admin)->post(route('admin.users.suspend', $reader))->assertSessionHasErrors('reason');
    $this->actingAs($admin)->post(route('admin.users.suspend', $reader), ['reason' => 'Spamming links in book clubs'])->assertRedirect();
    expect($reader->fresh()->suspension_reason)->toBe('Spamming links in book clubs');

    $this->post('/logout');
    $this->post('/login', ['email' => $reader->email, 'password' => 'password']);
    $this->get('/feed')->assertRedirect(route('login'));
    $this->get(route('login'))->assertSee('Spamming links in book clubs')->assertSee('appeal');

    $this->post(route('help.store'), ['email' => $reader->email, 'topic' => 'appeal', 'body' => 'Those were links to my own book reviews.']);
    $ticket = SupportTicket::where('topic', 'appeal')->first();
    $ticket->forceFill(['user_id' => $reader->id])->save();
    $this->actingAs($admin)->post(route('admin.help.reply', $ticket), ['reply' => 'You’re right, sorry!', 'unsuspend' => '1', 'close' => '1']);
    expect($reader->fresh()->suspended_at)->toBeNull()->and($ticket->fresh()->status)->toBe('closed');
});
