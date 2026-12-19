<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kbm:notify-unrecorded')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('telegram:send-digest')->everyFiveMinutes()->withoutOverlapping();
