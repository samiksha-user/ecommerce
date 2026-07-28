<?php

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Webkul\Esewa\Http\Controllers\EsewaController;

Route::group(['middleware' => ['web']], function () {
    Route::prefix('esewa')->group(function () {
        Route::get('/redirect', [EsewaController::class, 'redirect'])->name('esewa.redirect');

        /**
         * eSewa redirects the customer back via a GET request carrying the
         * base64 `data` payload, so CSRF verification is skipped here.
         */
        Route::match(['get', 'post'], '/success', [EsewaController::class, 'success'])
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->name('esewa.success');

        Route::match(['get', 'post'], '/failure', [EsewaController::class, 'failure'])
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->name('esewa.failure');
    });
});
