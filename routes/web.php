<?php

use Illuminate\Support\Facades\Route;

/*
| Web routes — Sembly is a JSON API, so there are no web pages here.
| This file is required by the Laravel framework bootstrap and must exist.
*/

Route::get('/', function () {
    return response()->json(['name' => 'Sembly API', 'status' => 'ok']);
});
