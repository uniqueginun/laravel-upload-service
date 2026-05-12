<?php

namespace App\Http\Controllers;

use App\Services\UploadService;
use App\Services\UploadServiceDto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
}
