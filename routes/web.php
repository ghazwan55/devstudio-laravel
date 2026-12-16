<?php

use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    DB::select('select 1');

    return response()->json([
        'success' => true,
        'message' => 'Server is running',
    ]);
});

Route::get('/setup/bootstrap', [SetupController::class, 'bootstrap']);

Route::view('/preview', 'preview');
