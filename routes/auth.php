<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\VendorAuthController;
use Illuminate\Support\Facades\Route;

Route::controller(AdminAuthController::class)->group(function () {
    Route::get('admin/login', 'adminLoginView')->name('admin.login.view');
    Route::post('admin/login', 'adminLoginPost')->name('admin.login.post');
    Route::get('admin/forgot-password', 'adminForgotPasswordView')->name('admin.forgot-password.view');
    Route::post('admin/forgot-password', 'adminForgotPasswordPost')->name('admin.forgot-password.post');
    Route::get('admin/verify-otp', 'adminVerifyOtpView')->name('admin.verify-otp.view');
    Route::post('admin/verify-otp', 'adminVerifyOtpPost')->name('admin.verify-otp.post');
    Route::get('admin/reset-password', 'adminResetPasswordView')->name('admin.reset-password.view');
    Route::post('admin/reset-password', 'adminResetPasswordPost')->name('admin.reset-password.post');
    Route::get('admin/logout', 'adminLogout')->name('admin.logout');
});

Route::controller(VendorAuthController::class)->group(function () {
    Route::get('vendor/login', 'vendorLoginView')->name('vendor.login.view');
    Route::post('vendor/login', 'vendorLoginPost')->name('vendor.login.post');
    Route::get('vendor/register', 'vendorRegisterView')->name('vendor.register.view');
    Route::post('vendor/register', 'vendorRegisterPost')->name('vendor.register.post');
});