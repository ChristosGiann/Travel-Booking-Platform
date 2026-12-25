<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('app');
});

Route::view('/manager/calendar', 'app');
Route::view('/account', 'app');
Route::view('/properties/{slug}', 'app');

require __DIR__.'/auth.php';

require __DIR__.'/management.php';

require __DIR__.'/catalog.php';
