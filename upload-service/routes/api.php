<?php

use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\TusUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('app.client')->group(function () {
    Route::post('/attachments', [AttachmentController::class, 'store']);
    Route::get('/attachments', [AttachmentController::class, 'index']);
    Route::get('/attachments/{uuid}', [AttachmentController::class, 'show']);
    Route::get('/attachments/{uuid}/download', [AttachmentController::class, 'download']);
    Route::get('/attachments/{uuid}/view', [AttachmentController::class, 'view']);
    Route::get('/attachments/{uuid}/stream', [AttachmentController::class, 'stream']);
    Route::delete('/attachments/{uuid}', [AttachmentController::class, 'destroy']);
});

Route::prefix('/upload')->middleware('app.client')->group(function () {
    Route::get('/tus-uploads/{uploadKey}/attachment', [TusUploadController::class, 'showByUploadKey']);
    Route::get('/tus-client-uploads/{clientUploadId}/attachment', [TusUploadController::class, 'showByClientUploadId']);

    Route::any('/tus/{any?}', [TusUploadController::class, 'handle'])
        ->where('any', '.*');
});