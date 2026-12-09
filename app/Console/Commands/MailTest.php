<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sends one plain email right now (no queue) and prints the mail server's exact error if it fails. */
class MailTest extends Command
{
    protected $signature = 'bookworm:mail-test {to : email address to send the test to}';

    protected $description = 'Check that email sending works, and show why if it does not';

    public function handle(): int
    {
        $this->line('Mailer: ' . config('mail.default') . ' · host: ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port'));
        $this->line('From: ' . config('mail.from.address'));
        $this->line('Site address (APP_URL): ' . config('app.url'));
        $this->line('Email confirmation required: ' . (config('auth.require_email_verification') ? 'yes' : 'NO — set REQUIRE_EMAIL_VERIFICATION=true'));

        if (! preg_match('#^https://[^/]+#', (string) config('app.url'))) {
            $this->warn('APP_URL looks wrong — it must look like https://bookworm.shamz.dev (two slashes), or links in emails break.');
        }

        try {
            Mail::raw('If you can read this, Bookworm can send email. 📚', function ($message) {
                $message->to($this->argument('to'))->subject('Bookworm test email');
            });
        } catch (Throwable $e) {
            $this->error('Sending failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Sent. Check the inbox (and the spam folder) of ' . $this->argument('to') . '.');

        return self::SUCCESS;
    }
}
