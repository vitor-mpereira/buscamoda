<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('catalog:expire-offers')->hourly()->withoutOverlapping();
Schedule::command('catalog:purge-media')->hourly()->withoutOverlapping();
Schedule::command('search:index-images')->everyFiveMinutes()->withoutOverlapping(15)
    ->when(fn (): bool => filled(config('vision.internal_token')));
Schedule::command('search:purge-expired')->everyMinute()->withoutOverlapping(10);
