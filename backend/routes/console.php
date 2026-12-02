<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('scrape:all')->everySixHours()->withoutOverlapping();
Schedule::command('jobs:clean-expired')->dailyAt('00:00');
