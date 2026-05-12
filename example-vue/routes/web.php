<?php

use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('upload', 'Upload')->name('upload');
    Route::post('upload', [UploadController::class, 'store'])->name('upload.store');
});

require __DIR__.'/settings.php';
