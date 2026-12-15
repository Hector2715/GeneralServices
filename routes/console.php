<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bcv:sync')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

