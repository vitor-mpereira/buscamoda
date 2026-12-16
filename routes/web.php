<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Foundation', ['appName' => config('app.name')]);
