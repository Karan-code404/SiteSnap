<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BusinessController::class, 'create'])->name('home');
Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
Route::get('/businesses/{business}/review', [BusinessController::class, 'review'])->name('businesses.review');
Route::post('/businesses/{business}/extract', [BusinessController::class, 'extract'])->name('businesses.extract');
Route::post('/businesses/{business}/manual-fallback', [BusinessController::class, 'saveManualFallback'])->name('businesses.manual-fallback');
Route::post('/businesses/{business}/analyze', [BusinessController::class, 'analyze'])->name('businesses.analyze');
Route::get('/businesses/{business}/verify', [BusinessController::class, 'showVerify'])->name('businesses.verify');
Route::post('/businesses/{business}/verify', [BusinessController::class, 'verify'])->name('businesses.verify.store');
Route::post('/businesses/{business}/generate', [WebsiteController::class, 'generate'])->name('businesses.generate');
Route::get('/businesses/{business}/editor', [WebsiteController::class, 'editor'])->name('businesses.editor');
Route::patch('/businesses/{business}/sections/{section}', [WebsiteController::class, 'updateSection'])->name('businesses.sections.update');
Route::post('/businesses/{business}/sections/{section}/regenerate', [WebsiteController::class, 'regenerateSection'])->name('businesses.sections.regenerate');
Route::post('/businesses/{business}/publish', [WebsiteController::class, 'publish'])->name('businesses.publish');
Route::post('/businesses/{business}/unpublish', [WebsiteController::class, 'unpublish'])->name('businesses.unpublish');

Route::get('/site/{slug}', [WebsiteController::class, 'publicSite'])->name('site.public');
