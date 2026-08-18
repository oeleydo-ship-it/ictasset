<?php

use App\Http\Controllers\Api\UpdateApiController;
use Illuminate\Support\Facades\Route;

Route::get('/public-key', [UpdateApiController::class, 'publicKey'])->name('api.updates.public-key');
Route::post('/check', [UpdateApiController::class, 'check'])->name('api.check');
Route::post('/updates/check', [UpdateApiController::class, 'check'])->name('api.updates.check');
Route::post('/updates/releases/upload', [UpdateApiController::class, 'uploadRelease'])->name('api.updates.releases.upload');
Route::get('/updates/download/{release}', [UpdateApiController::class, 'download'])->name('api.updates.download');
