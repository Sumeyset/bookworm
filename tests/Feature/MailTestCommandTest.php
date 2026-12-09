<?php

use Illuminate\Support\Facades\Mail;

test('the mail test command sends one email straight away', function () {
    Mail::fake();

    $this->artisan('bookworm:mail-test', ['to' => 'someone@example.test'])->assertSuccessful();
});
