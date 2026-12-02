<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('scrape:reliefweb')->everySixHours()->withoutOverlapping();
Schedule::command('scrape:ethiojobs')->cron('5 */6 * * *')->withoutOverlapping();
Schedule::command('scrape:unjobs')->cron('0 */12 * * *')->withoutOverlapping();
Schedule::command('jobs:clean-expired')->daily();
