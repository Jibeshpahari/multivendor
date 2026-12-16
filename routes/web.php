<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->group(function () {
    // =======================  ADMIN ============================
    // Route::get('/', 'adminLoginView');
    Route::get('/', function() {
        return view('admin.layout.demo');
    });
});
