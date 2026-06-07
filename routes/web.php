<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
| All routes are handled by Vue Router (SPA).
| The catch-all route serves the Vue app.
*/

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');
