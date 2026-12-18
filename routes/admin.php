<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\NoteController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use Illuminate\Support\Facades\Route;

// Prefix & name decleared in app.php as "admin"
Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

Route::controller(ProductController::class)->prefix('products')->name('products.')->group( function () {
    Route::get('/', 'index')->name('index');
    Route::get('/add', 'add')->name('add');
    Route::get('/edit/{product}', 'edit')->name('edit');
    Route::post('/save/{product?}', 'save')->name('save');
    Route::get('/delete/{product}', 'delete')->name('delete');
    Route::post('/toggle-status', 'toggleStatus')->name('toggleStatus');
    // Media
    Route::post('/add-to-media/{product?}', 'addToMedia')->name('add.media');
    Route::get('/get-media/{product}', 'getMedia')->name('get.media');
});

Route::controller(OrderController::class)->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/add', 'add')->name('add');
    Route::get('/edit/{order}', 'edit')->name('edit');
    Route::post('/save/{order?}', 'save')->name('save');
});

Route::controller(CategoryController::class)->prefix('product/categories')->name('categories.')->group( function() {
    Route::get('/', 'index')->name('index');
    Route::get('/add', 'add')->name('add');
    Route::get('/edit/{category}', 'edit')->name('edit');
    Route::post('/save/{category?}', 'save')->name('save');
    Route::get('/delete/{category}', 'delete')->name('delete');
    Route::post('/toggle-status', 'toggleStatus')->name('toggleStatus');
    Route::get('/{category}/subcategories', 'subcategories')->name('subcategories');
    Route::post('/export', 'export')->name('export');
});

Route::controller(UserController::class)->prefix('customers')->name('customers.')->group( function () {
    Route::get('/', 'index')->name('index');
    Route::get('/add', 'add')->name('add');
    Route::get('/details', 'add')->name('add');
    Route::get('/edit/{customers}', 'edit')->name('edit')->withTrashed();
    Route::post('/save/{customers?}', 'save')->name('save')->withTrashed();
});

Route::controller(VendorController::class)->prefix('vendors')->name('vendors.')->group( function () {
    Route::get('/', 'index')->name('index');
    Route::get('/add', 'add')->name('add');
    Route::get('/details/{vendor}', 'details')->name('details');
    Route::get('/edit/{vendor}', 'edit')->name('edit')->withTrashed();
    Route::post('/save/{vendor?}', 'save')->name('save')->withTrashed();
});

Route::controller(SiteSettingsController::class)->prefix('settings')->name('settings.')->group(function () {
    Route::get('site-settings', 'index')->name('site-settings');
    Route::get('clear-cache', 'clearCache')->name('clear-cache');
    Route::post('/settings/site-identity', 'storeSiteSettings')->name('site-setting.store');
    Route::post('/save/pagination', 'savePagination')->name('save.pagination');
    // Route::put('/settings/site-identity/{setting}', 'updateSiteIdentity')->name('site-identity.update');
});

Route::controller(NoteController::class)->prefix('task-notes')->name('notes.')->group( function () {
    Route::get('/', 'index')->name('index');
    Route::post('/save/{note?}', 'save')->name('save');
    Route::post('/add-new-topic', 'addTopic')->name('add.topic');
    Route::post('mark-done', 'done')->name('mark-done');
    Route::post('/notes', 'store')->name('store');
    Route::post('/notes/restore', 'restore')->name('restore');
    Route::post('/notes/{id}', 'update')->name('update');
    Route::get('/notes/backup/download', 'download')->name('backup.download');

});