<?php

use App\Http\Controllers\FakeNewsController;
use App\Http\Controllers\TestEvidenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FakeNewsController::class, 'index'])->name('fake-news.index');

Route::get('/test-evidence', TestEvidenceController::class)->name('test-evidence');

Route::post('/predict', [FakeNewsController::class, 'predict'])
    ->middleware('throttle:30,1')
    ->name('fake-news.predict');

Route::get('/ml-status', [FakeNewsController::class, 'mlStatus'])
    ->middleware('throttle:60,1')
    ->name('fake-news.ml-status');

Route::get('/predictions/export', [FakeNewsController::class, 'export'])
    ->middleware('throttle:15,1')
    ->name('fake-news.export');

Route::delete('/predictions/{prediction}', [FakeNewsController::class, 'destroy'])
    ->middleware('throttle:60,1')
    ->name('fake-news.predictions.destroy');
