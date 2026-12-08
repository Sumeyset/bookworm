<?php

use App\Http\Middleware\KeepBrandName;

test('Bookworm in page text is marked so browsers never translate it', function () {
    $html = '<title>Bookworm</title><p class="Bookworm-x">Welcome to Bookworm!</p>'
        . '<img alt="Bookworm logo"><script>let a = "Bookworm";</script><textarea>Bookworm</textarea><!-- Bookworm -->';

    expect(KeepBrandName::protect($html))->toBe(
        '<title>Bookworm</title><p class="Bookworm-x">Welcome to <span translate="no" class="notranslate">Bookworm</span>!</p>'
        . '<img alt="Bookworm logo"><script>let a = "Bookworm";</script><textarea>Bookworm</textarea><!-- Bookworm -->'
    );
});

test('pages come out with the name protected', function () {
    $this->get('/login')->assertOk()->assertSee('<span translate="no" class="notranslate">Bookworm</span>', false);
});

test('the logo wordmark reads Bookworm in every language', function (string $locale) {
    $this->withSession(['locale' => $locale])->get('/')
        ->assertOk()
        ->assertSee('translate="no">Book<span', false)
        ->assertSee('">worm</span>', false)
        ->assertDontSeeText('Kitabqurd')
        ->assertDontSeeText('Kitapkurd');
})->with(['az', 'tr', 'ru']);
