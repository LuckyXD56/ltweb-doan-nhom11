<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

// REST API (Mục 3 dòng 8) - chạy với session cookie + CSRF hoặc auth
Route::get('/rooms', [ApiController::class, 'rooms']);
Route::get('/rooms/{id}', [ApiController::class, 'roomShow'])->whereNumber('id');

Route::middleware('web')->group(function () {
    Route::post('/appointments', [ApiController::class, 'storeAppointment']);
    Route::patch('/invoices/{id}/collect', [ApiController::class, 'collectInvoice'])->whereNumber('id');
});
