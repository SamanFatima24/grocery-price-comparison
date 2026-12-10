<?php

use Illuminate\Support\Facades\Schedule;

// Refresh every store's prices once a day (requires `php artisan schedule:work`
// or a cron entry running `php artisan schedule:run` every minute).
Schedule::command('prices:scrape')->dailyAt('03:00')->withoutOverlapping();
