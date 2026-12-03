<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('scrape:all')->everySixHours()->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --tries=3')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('jobs:send-digest')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('jobs:clean-expired')->dailyAt('00:00');
