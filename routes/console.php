<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('desk:rotina')->everyFiveMinutes()->withoutOverlapping();
