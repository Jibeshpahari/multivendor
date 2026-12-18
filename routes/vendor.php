<?php

// Prefix & name decleared in app.php as "vendor"

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Vendor\VendorController;
use Illuminate\Support\Facades\Route;

Route::post('/logout', [AuthController::class, 'vendorLogout'])->name('logout');
Route::get('/dashboard', [VendorController::class, 'index'])->name('dashboard');