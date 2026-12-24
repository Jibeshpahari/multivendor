<?php

// Prefix & name decleared in app.php as "vendor"

use App\Http\Controllers\Auth\VendorAuthController;
use App\Http\Controllers\Vendor\VendorController;
use Illuminate\Support\Facades\Route;

Route::post('/logout', [VendorAuthController::class, 'vendorLogout'])->name('logout');
Route::get('/dashboard', [VendorController::class, 'index'])->name('dashboard');
Route::get('/categories', [VendorController::class, 'categories'])->name('categories.index');
Route::get('/categories/check-name', [VendorController::class, 'checkCategoryName'])->name('categories.check-name');
Route::post('/categories', [VendorController::class, 'storeCategoryRequest'])->name('categories.store');
Route::put('/categories/{category}', [VendorController::class, 'updateCategoryRequest'])->name('categories.update');
Route::delete('/categories/{category}', [VendorController::class, 'deleteCategoryRequest'])->name('categories.destroy');
Route::get('/products', [VendorController::class, 'products'])->name('products.index');