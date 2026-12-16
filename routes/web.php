<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    DB::select('select 1');

    return response()->json([
        'success' => true,
        'message' => 'Server is running',
    ]);
});

Route::view('/preview', 'preview');
