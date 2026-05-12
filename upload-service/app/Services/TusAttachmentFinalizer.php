<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\AttachmentModule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TusAttachmentFinalizer
{
    public function __construct(
        private readonly StoragePathResolver $pathResolver,
    ) {
    }

    public function finalize(string $appCode, array $fileDetails): ?Attachment
    {
        $metadata = $this->normalizeMetadata($fileDetails['metadata'] ?? []);

        $moduleCode = $metadata['module_code'] ?? null;
        $attachType = $metadata['attach_type'] ?? null;
        $attachId = $metadata['attach_id'] ?? null;
        $clientUploadId = $metadata['client_upload_id'] ?? null;

        if (! $moduleCode || ! $attachType || ! $attachId) {
            throw ValidationException::withMessages([
                'metadata' => 'Tus metadata must include module_code, attach_type, and attach_id.',
            ]);
        }

        if ($clientUploadId) {
            $existing = Attachment::query()
                ->where('app_code', $appCode)
                ->where('client_upload_id', $clientUploadId)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $module = AttachmentModule::query()
            ->where('app_code', $appCode)
            ->where('module_code', $moduleCode)
            ->where('attach_type', $attachType)
            ->where('is_active', true)
            ->first();

        if (! $module) {
            throw ValidationException::withMessages([
                'module_code' => 'Attachment module is not configured or inactive.',
            ]);
        }

        $tempPath = $this->resolveTempFilePath($fileDetails);

        if (! $tempPath || ! File::exists($tempPath)) {
            throw ValidationException::withMessages([
                'file' => 'Completed Tus temporary file was not found.',
            ]);
        }

        $originalFilename = $this->resolveOriginalFilename($fileDetails, $metadata);
        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION) ?: 'bin');
        $mimeType = File::mimeType($tempPath) ?: ($metadata['filetype'] ?? 'application/octet-stream');
        $sizeBytes = File::size($tempPath);

        $this->validateCompletedFile($module, $extension, $mimeType, $sizeBytes);

        $uuid = (string) Str::uuid();

        $relativePath = $this->pathResolver->resolveRelativePath(
            appCode: $appCode,
            module: $module,
            uuid: $uuid,
            extension: $extension,
        );

        $absolutePath = $this->pathResolver->absolutePath(
            storageRootCode: $module->storage_root_code,
            relativePath: $relativePath,
        );

        $this->pathResolver->ensureDirectoryForFile($absolutePath);

        return DB::transaction(function () use (
            $appCode,
            $module,
            $attachId,
            $clientUploadId,
            $fileDetails,
            $metadata,
            $tempPath,
            $absolutePath,
            $relativePath,
            $uuid,
            $originalFilename,
            $extension,
            $mimeType,
            $sizeBytes
        ) {
            File::move($tempPath, $absolutePath);

            return Attachment::query()->create([
                'uuid' => $uuid,
                'app_code' => $appCode,
                'attachment_module_id' => $module->id,
                'storage_root_code' => $module->storage_root_code,
                'module_code' => $module->module_code,
                'attach_type' => $module->attach_type,
                'attach_id' => (string) $attachId,

                'original_filename' => $originalFilename,
                'stored_filename' => basename($absolutePath),
                'extension' => $extension,
                'mime_type' => $mimeType,
                'size_bytes' => $sizeBytes,
                'relative_path' => $relativePath,
                'checksum_sha256' => hash_file('sha256', $absolutePath),

                'status' => 'active',
                'upload_driver' => 'tus',
                'tus_upload_key' => $this->resolveTusUploadKey($fileDetails),
                'client_upload_id' => $clientUploadId,

                'metadata' => $this->cleanBusinessMetadata($metadata),
                'uploaded_at' => now(),
            ]);
        });
    }

    private function validateCompletedFile(
        AttachmentModule $module,
        string $extension,
        string $mimeType,
        int $sizeBytes
    ): void {
        // if ($module->max_file_size_bytes !== null && $sizeBytes > $module->max_file_size_bytes) {
        //     throw ValidationException::withMessages([
        //         'file' => 'Uploaded file exceeds the module size limit.',
        //     ]);
        // }

        // $allowedExtensions = $module->allowed_extensions ?: [];

        // if (! empty($allowedExtensions)) {
        //     $allowedExtensions = array_map(
        //         fn ($ext) => strtolower(trim($ext, '.')),
        //         $allowedExtensions
        //     );

        //     if (! in_array(strtolower($extension), $allowedExtensions, true)) {
        //         throw ValidationException::withMessages([
        //             'file' => "Extension [{$extension}] is not allowed.",
        //         ]);
        //     }
        // }

        // $allowedMimeTypes = $module->allowed_mime_types ?: [];

        // if (! empty($allowedMimeTypes) && ! in_array($mimeType, $allowedMimeTypes, true)) {
        //     throw ValidationException::withMessages([
        //         'file' => "MIME type [{$mimeType}] is not allowed.",
        //     ]);
        // }
    }

    private function normalizeMetadata(array $metadata): array
    {
        $normalized = [];

        foreach ($metadata as $key => $value) {
            if (is_array($value) && array_key_exists('value', $value)) {
                $value = $value['value'];
            }

            $normalized[$key] = is_scalar($value) ? (string) $value : $value;
        }

        return $normalized;
    }

    private function resolveOriginalFilename(array $fileDetails, array $metadata): string
    {
        return $metadata['filename']
            ?? $metadata['name']
            ?? $fileDetails['name']
            ?? 'uploaded-file.bin';
    }

    private function resolveTempFilePath(array $fileDetails): ?string
    {
        foreach (['file_path', 'path', 'upload_path', 'pathname'] as $key) {
            if (! empty($fileDetails[$key]) && is_string($fileDetails[$key])) {
                return $fileDetails[$key];
            }
        }

        $uploadDir = rtrim(config('upload-service.tus.temp_path'), '/');

        foreach (['name', 'key'] as $key) {
            if (! empty($fileDetails[$key]) && is_string($fileDetails[$key])) {
                $candidate = $uploadDir . '/' . basename($fileDetails[$key]);

                if (File::exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function resolveTusUploadKey(array $fileDetails): ?string
    {
        foreach (['key', 'upload_key', 'id'] as $key) {
            if (! empty($fileDetails[$key]) && is_string($fileDetails[$key])) {
                return basename($fileDetails[$key]);
            }
        }

        if (! empty($fileDetails['location']) && is_string($fileDetails['location'])) {
            return basename(parse_url($fileDetails['location'], PHP_URL_PATH) ?: $fileDetails['location']);
        }

        if (! empty($fileDetails['file_path']) && is_string($fileDetails['file_path'])) {
            return basename($fileDetails['file_path']);
        }

        return null;
    }

    private function cleanBusinessMetadata(array $metadata): array
    {
        unset(
            $metadata['module_code'],
            $metadata['attach_type'],
            $metadata['attach_id'],
            $metadata['client_upload_id'],
            $metadata['filename'],
            $metadata['filetype'],
            $metadata['name'],
            $metadata['type']
        );

        return $metadata;
    }
}