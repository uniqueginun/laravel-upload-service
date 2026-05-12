<?php

namespace App\Services;

use App\Models\AttachmentModule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class FileValidationService
{
    public function validateFile(AttachmentModule $module, UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'files' => 'One of the uploaded files is invalid.',
            ]);
        }

        $this->validateSize($module, $file);
        $this->validateExtension($module, $file);
        $this->validateMimeType($module, $file);
    }

    private function validateSize(AttachmentModule $module, UploadedFile $file): void
    {
        $maxSize = $module->max_file_size_bytes;

        if ($maxSize === null) {
            return;
        }

        if ($file->getSize() > $maxSize) {
            throw ValidationException::withMessages([
                'files' => "File [{$file->getClientOriginalName()}] exceeds the allowed size.",
            ]);
        }
    }

    private function validateExtension(AttachmentModule $module, UploadedFile $file): void
    {
        $allowedExtensions = $module->allowed_extensions;

        if (empty($allowedExtensions)) {
            return;
        }

        $extension = strtolower($file->getClientOriginalExtension());

        $allowedExtensions = array_map(
            fn ($ext) => strtolower(trim($ext, '.')),
            $allowedExtensions
        );

        if (! in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'files' => "File extension [{$extension}] is not allowed.",
            ]);
        }
    }

    private function validateMimeType(AttachmentModule $module, UploadedFile $file): void
    {
        $allowedMimeTypes = $module->allowed_mime_types;

        if (empty($allowedMimeTypes)) {
            return;
        }

        $mimeType = $file->getMimeType();

        if (! in_array($mimeType, $allowedMimeTypes, true)) {
            throw ValidationException::withMessages([
                'files' => "File MIME type [{$mimeType}] is not allowed.",
            ]);
        }
    }
}