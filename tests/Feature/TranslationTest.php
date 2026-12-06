<?php

use App\Models\User;

test('visitors get Bookworm in their browser language, and can switch', function () {
    $this->withHeader('Accept-Language', 'az-AZ,az;q=0.9,en;q=0.5')->get('/')->assertOk()
        ->assertSee('Oxu həyatınız,')->assertSee('lang="az"', false);
    $this->withHeader('Accept-Language', 'de-DE')->get('/')->assertSee('Your reading life,'); // not offered: English

    $this->post(route('locale.switch'), ['locale' => 'tr'])->assertRedirect();
    $this->get('/')->assertSee('Okuma hayatın,');
    $this->post(route('locale.switch'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

test('a reader’s language is saved on their account, with translated plurals and error messages', function () {
    $user = User::factory()->create(['locale' => null, 'name' => 'Leyla Aliyeva']); // fixed: a name like O'Brien would be HTML-escaped
    $this->actingAs($user)->post(route('locale.switch'), ['locale' => 'ru']);
    expect($user->fresh()->locale)->toBe('ru');

    $this->actingAs($user->fresh())->get('/')->assertSee(__('Welcome, :name!', ['name' => $user->name], 'ru'), false)
        ->assertSee('книг на полке'); // 0 → the "many" form
    $this->actingAs($user->fresh())->from(route('help.show'))->post(route('help.store'), ['topic' => 'idea', 'body' => ''])
        ->assertSessionHasErrors('body');
    expect(session('errors')->first('body'))->toContain('сообщение')->not->toContain('body');
});
