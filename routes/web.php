<?php

use App\Http\Controllers\BusinessController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BusinessController::class, 'create'])->name('home');
Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
Route::get('/businesses/{business}/review', [BusinessController::class, 'review'])->name('businesses.review');
