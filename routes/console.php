<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
 * Scheduled work. Run `php artisan schedule:work` locally, or one cron entry in
 * production: `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`.
 */

Schedule::command('bookings:reminders')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('bookings:release-abandoned')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('fleet:document-reminders')->dailyAt('08:00')->onOneServer();
Schedule::command('partners:hold-overdue')->dailyAt('07:30')->onOneServer();
Schedule::command('partners:statements')->dailyAt('06:00')->onOneServer(); // acts on the statement day in Settings

Schedule::command('activitylog:clean')->weekly()->onOneServer();
Schedule::command('horizon:snapshot')->everyFiveMinutes();
Schedule::command('model:prune')->daily();
