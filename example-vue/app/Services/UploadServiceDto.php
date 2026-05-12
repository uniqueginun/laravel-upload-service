<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class UploadServiceDto
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public string $moduleCode, 
        public string $attachType, 
        public string $attachId, 
        public UploadedFile $file, 
        public array $metadata = []
    )
    {
        
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            moduleCode: $request->input('module_code'),
            attachType: $request->input('attach_type'),
            attachId: $request->input('attach_id'),
            file: $request->file('attachment'),
            metadata: $request->input('metadata', [])
        );
    }
}
