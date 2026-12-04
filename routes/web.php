<?php

use App\Http\Controllers\BusinessController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BusinessController::class, 'create'])->name('home');
Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
Route::get('/businesses/{business}/review', [BusinessController::class, 'review'])->name('businesses.review');
Route::post('/businesses/{business}/extract', [BusinessController::class, 'extract'])->name('businesses.extract');
Route::post('/businesses/{business}/manual-fallback', [BusinessController::class, 'saveManualFallback'])->name('businesses.manual-fallback');
