<?php

use App\Support\Alerts;
use App\Support\Barnaby\WeeklyPicks;
use App\Support\Digest;
use App\Support\Streak;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily jobs. Run the scheduler on the server with a cron entry:
//   * * * * * cd /path/to/bookworm && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('backup:database')->dailyAt('03:10');
Schedule::command('backup:files')->dailyAt('03:40');
Schedule::command('covers:warm --limit=500')->dailyAt('04:20');

// Reading streaks: freezes cover yesterday just after midnight; reminders go out hourly
// (each reader gets theirs at the hour they picked, in their own time zone).
Schedule::call(fn () => Streak::applyFreezes())->name('streaks:freezes')->hourlyAt(5); // each reader's own midnight
Schedule::call(fn () => Streak::sendReminders())->name('streaks:reminders')->hourlyAt(2);

// Barnaby's pick of the week, Monday morning, for readers who read in the last two weeks.
Schedule::call(fn () => WeeklyPicks::send())->name('barnaby:weekly')->weeklyOn(1, '10:17');

// The weekly email, Sunday evening.
Schedule::call(fn () => Digest::sendAll())->name('email:weekly')->weeklyOn(0, '17:23');

// Hourly check: disk space, backups, failed background jobs (emails ALERT_EMAIL or the admins).
Schedule::call(fn () => Alerts::checkHealth())->name('health:check')->hourlyAt(37);

// The background queue (emails, sign-in alerts, follower notifications). A permanent
// `queue:work` service is faster (DEPLOY.md); this makes sure nothing waits forever without one.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->name('queue:drain')->everyMinute()->withoutOverlapping()->runInBackground();
