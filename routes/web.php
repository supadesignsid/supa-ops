<?php

use App\Http\Controllers\LotNumberController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route::middleware(['auth'])
//     ->prefix('lot-numbers')
//     ->name('lot-numbers.')
//     ->controller(LotNumberController::class)
//     ->group(function () {
//         Route::get('/', 'index')->name('index');
//         Route::post('/', 'store')->name('store');
//         Route::post('/bulk-store', 'bulkStore')->name('bulk-store');
//         Route::get('/queue-preview', 'queuePreview')->name('queue-preview');
//         Route::get('/{lotNumber}/edit', 'edit')->name('edit');
//         Route::put('/{lotNumber}', 'update')->name('update');
//         Route::delete('/{lotNumber}', 'destroy')->name('destroy');
//     });
Route::prefix('lot-numbers')
    ->name('lot-numbers.')
    ->controller(LotNumberController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/bulk-store', 'bulkStore')->name('bulk-store');
        Route::get('/queue-preview', 'queuePreview')->name('queue-preview');
        Route::get('/{lotNumber}/edit', 'edit')->name('edit');
        Route::put('/{lotNumber}', 'update')->name('update');
        Route::delete('/{lotNumber}', 'destroy')->name('destroy');
    });

// Route::get('/lot-numbers', [LotNumberController::class, 'index'])->name('lot-numbers.index');
// Route::post('/lot-numbers', [LotNumberController::class, 'store'])->name('lot-numbers.store');
// Route::post('/lot-numbers/bulk', [LotNumberController::class, 'bulkStore'])->name('lot-numbers.bulk-store');
// Route::get('/lot-numbers/queue-preview', [LotNumberController::class, 'queuePreview'])->name('lot-numbers.queue-preview');
// Route::get('/lot-numbers/{lotNumber}/edit', [LotNumberController::class, 'edit'])->name('lot-numbers.edit');
// Route::delete('/lot-numbers/{lotNumber}/destroy', [LotNumberController::class, 'destroy'])->name('lot-numbers.destroy');
// Route::put('/lot-numbers/{lotNumber}', [LotNumberController::class, 'update'])->name('lot-numbers.update');