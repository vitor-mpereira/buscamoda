<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('catalog:expire-offers')->hourly()->withoutOverlapping();
Schedule::command('catalog:purge-media')->hourly()->withoutOverlapping();
