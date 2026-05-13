<?php

namespace App\Http\Controllers;

use App\Models\UploadSession;
use App\Services\UploadService;
use App\Services\UploadServiceDto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    /**
     * Handle multipart upload payload from the Vue example form.
     */
    public function store(Request $request, UploadService $uploadService): RedirectResponse
    {
        $payload = UploadServiceDto::fromRequest($request);
        
        try {
            $response = $uploadService->handleUpload($payload);

            if ($response->successful()) {
                return back()->with('success', 'File uploaded successfully!');
            }

            throw new \Exception('Upload failed with status: ' . $response->status());
        }

        catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'File upload failed: ' . $e->getMessage());
        }
    }

    public function createSession(Request $request)
    {
        $request->validate([
            'module_code' => 'required|string',
            'attach_type' => 'required|string',
        ]);

        $uploadSession = UploadSession::create([
            'session_id' => Str::uuid(),
            'user_id' => $request->user()->id,
            'module_code' => $request->input('module_code'),
            'attach_type' => $request->input('attach_type'),
            'expires_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'session_id' => $uploadSession->session_id,
        ]);
    }
}
