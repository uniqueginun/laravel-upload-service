<?php

namespace App\Services;

use App\Services\UploadServiceDto;
use Illuminate\Http\Client\PendingRequest;

class UploadService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected readonly PendingRequest $httpClient
    )
    {
        
    }

    public function handleUpload(UploadServiceDto $payload)
    {
        return $this->httpClient->attach(
            'files', 
            file_get_contents($payload->file->getRealPath()), 
            $payload->file->getClientOriginalName()
        )->post('/attachments', [
            'module_code' => $payload->moduleCode,
            'attach_type' => $payload->attachType,
            'attach_id' => $payload->attachId,
            'metadata' => $payload->metadata,
        ])->throw();
    }
}
