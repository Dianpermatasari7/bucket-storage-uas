<?php

use App\Http\Controllers\BucketStorageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BucketStorageController::class, 'index'])->name('storage.index');
Route::post('/buckets', [BucketStorageController::class, 'storeBucket'])->name('buckets.store');
Route::delete('/buckets/{bucket}', [BucketStorageController::class, 'destroyBucket'])->name('buckets.destroy');
Route::post('/buckets/{bucket}/folders', [BucketStorageController::class, 'storeFolder'])->name('folders.store');
Route::delete('/folders/{folder}', [BucketStorageController::class, 'destroyFolder'])->name('folders.destroy');
Route::post('/buckets/{bucket}/files', [BucketStorageController::class, 'uploadFiles'])->name('files.upload');
Route::delete('/files/{file}', [BucketStorageController::class, 'destroyFile'])->name('files.destroy');
