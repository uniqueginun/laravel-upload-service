<?php

use App\Http\Controllers\UploadController;
use App\Models\UploadSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('upload', 'Upload')->name('upload');
    Route::post('upload', [UploadController::class, 'store'])->name('upload.store');
    Route::post('upload/sessions', [UploadController::class, 'createSession'])->name('upload.sessions.create');
});

Route::get('/api/internal/upload/authorize', function (Request $request) {
    $sessionId = $request->header('x-upload-session-id');

    info('auth info', $conditions = [
        'session_id' => $sessionId,
        'user_id' => $request->user()->id,
    ]);

    if (! $sessionId) {
        return response()->json(['message' => 'Missing upload session.'], 401);
    }

    $uploadSession = UploadSession::query()->where($conditions)->where('expires_at', '>', now())->first();

    info($uploadSession);

    if (! $uploadSession) {
        return response()->json(['message' => 'Invalid upload session.'], 403);
    }

    // Optional: check business permission again
    // Example: ticket permission
    // if (! auth()->user()->can('update', $ticket)) {
    //     return response()->json(['message' => 'Forbidden.'], 403);
    // }

    return response()->noContent(); // 204 = Nginx allows proxy
});

require __DIR__.'/settings.php';
