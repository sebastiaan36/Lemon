<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('media:bunny-stream')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
