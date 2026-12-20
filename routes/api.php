<?php

use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\OrderController;
use Illuminate\Support\Facades\Route;

/*
 * API кабинета покупателя. Только чтение: покупатель смотрит заявку и скачивает счёт.
 * {order} — ключ доступа из ссылки на заявку, не номер.
 */
Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('orders/{order}', [OrderController::class, 'show'])
        ->name('orders.show');

    Route::get('orders/{order}/invoice', [InvoiceController::class, 'download'])
        ->middleware('signed:relative')
        ->name('orders.invoice');
});
