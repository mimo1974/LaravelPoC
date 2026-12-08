<?php

use App\Http\Controllers\SocialAuthController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing', ['providers' => SocialAuthController::PROVIDERS])->name('home');

Route::middleware('throttle:10,1')
    ->prefix('auth/{provider}')
    ->whereIn('provider', array_keys(SocialAuthController::PROVIDERS))
    ->group(function (): void {
        Route::get('redirect', [SocialAuthController::class, 'redirect'])->name('auth.redirect');
        Route::get('callback', [SocialAuthController::class, 'callback'])->name('auth.callback');
    });

Route::middleware('auth')->group(function (): void {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::post('logout', [SocialAuthController::class, 'logout'])->name('logout');
});
