<?php

use Illuminate\Support\Facades\Schedule;

/*
 * The server needs one cron line for these:
 * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::command('members:renewal-reminders')->dailyAt('09:00')->timezone(config('samaj.timezone'));
Schedule::command('members:match-suggestions')->weeklyOn(0, '10:00')->timezone(config('samaj.timezone'));

// Sends the waiting emails, so that no separate queue worker has to run.
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping(10);
