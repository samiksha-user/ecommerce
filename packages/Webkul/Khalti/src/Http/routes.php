<?php

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Webkul\Khalti\Http\Controllers\KhaltiController;

Route::group(['middleware' => ['web']], function () {
    Route::prefix('khalti')->group(function () {
        Route::get('/redirect', [KhaltiController::class, 'redirect'])->name('khalti.redirect');

        /**
         * Khalti redirects the customer back via GET with the payment status
         * in the query string, so CSRF verification is skipped here.
         */
        Route::match(['get', 'post'], '/return', [KhaltiController::class, 'paymentReturn'])
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->name('khalti.return');
    });
});
