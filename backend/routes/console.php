<?php

use Illuminate\Support\Facades\Schedule;

// Scan all active job sources 24/7 every 2 hours and dispatch batched alerts
Schedule::command('scrape:all')->everyTwoHours()->withoutOverlapping();

// Process any queued notifications every 5 minutes
Schedule::command('queue:work --stop-when-empty --tries=3')->everyFiveMinutes()->withoutOverlapping();

// Send daily digest summaries at 08:00 AM
Schedule::command('jobs:send-digest')->dailyAt('08:00')->withoutOverlapping();

// Remind job seekers about saved jobs nearing deadline that have not been applied to
Schedule::command('jobs:remind-saved')->hourly()->withoutOverlapping();

// Deactivate expired vacancies daily at midnight
Schedule::command('jobs:clean-expired')->dailyAt('00:00');
