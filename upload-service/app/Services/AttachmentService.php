<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\AttachmentModule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttachmentService
{
    public function __construct(
        private readonly StoragePathResolver $pathResolver,
        private readonly FileValidationService $fileValidator,
    ) {
    }

    /**
     * @param array<int, UploadedFile> $files
     * @return array<int, Attachment>
     *
     * @throws Throwable
     */
    public function uploadMany(string $appCode, array $payload, array $files): array
    {
        if (empty($files)) {
            throw ValidationException::withMessages([
                'files' => 'At least one file is required.',
            ]);
        }

        $module = $this->findConfiguredModule(
            appCode: $appCode,
            moduleCode: $payload['module_code'],
            attachType: $payload['attach_type'],
        );

        $createdPaths = [];

        try {
            return DB::transaction(function () use ($appCode, $payload, $files, $module, &$createdPaths) {
                $attachments = [];

                foreach ($files as $file) {
                    if (! $file instanceof UploadedFile) {
                        throw ValidationException::withMessages([
                            'files' => 'Invalid file payload.',
                        ]);
                    }

                    $this->fileValidator->validateFile($module, $file);

                    $uuid = (string) Str::uuid();

                    $extension = strtolower(
                        $file->getClientOriginalExtension()
                            ?: $file->guessExtension()
                            ?: 'bin'
                    );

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

                    $directory = dirname($absolutePath);
                    $storedFilename = basename($absolutePath);

                    $file->move($directory, $storedFilename);

                    $createdPaths[] = $absolutePath;

                    $attachment = Attachment::query()->create([
                        'uuid' => $uuid,
                        'app_code' => $appCode,
                        'attachment_module_id' => $module->id,
                        'storage_root_code' => $module->storage_root_code,
                        'module_code' => $module->module_code,
                        'attach_type' => $module->attach_type,
                        'attach_id' => (string) $payload['attach_id'],
                        'original_filename' => $file->getClientOriginalName(),
                        'stored_filename' => $storedFilename,
                        'extension' => $extension,
                        'mime_type' => File::mimeType($absolutePath) ?: $file->getMimeType(),
                        'size_bytes' => File::size($absolutePath),
                        'relative_path' => $relativePath,
                        'checksum_sha256' => hash_file('sha256', $absolutePath),
                        'status' => 'active',
                        'metadata' => $payload['metadata'] ?? null,
                        'uploaded_at' => now(),
                    ]);

                    $attachments[] = $attachment;
                }

                return $attachments;
            });
        } catch (Throwable $exception) {
            foreach ($createdPaths as $path) {
                if (File::exists($path)) {
                    File::delete($path);
                }
            }

            throw $exception;
        }
    }

    public function listForRecord(string $appCode, array $filters)
    {
        return Attachment::query()
            ->where('app_code', $appCode)
            ->where('module_code', $filters['module_code'])
            ->where('attach_type', $filters['attach_type'])
            ->where('attach_id', (string) $filters['attach_id'])
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->latest('id')
            ->get();
    }

    public function findActiveByUuidForApp(string $appCode, string $uuid): Attachment
    {
        $attachment = Attachment::query()
            ->where('uuid', $uuid)
            ->where('app_code', $appCode)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->first();

        if (! $attachment) {
            throw ValidationException::withMessages([
                'attachment' => 'Attachment not found.',
            ]);
        }

        return $attachment;
    }

    public function getAbsolutePath(Attachment $attachment): string
    {
        $absolutePath = $this->pathResolver->absolutePath(
            storageRootCode: $attachment->storage_root_code,
            relativePath: $attachment->relative_path,
        );

        $this->pathResolver->assertFileExists($absolutePath);

        return $absolutePath;
    }

    public function softDelete(string $appCode, string $uuid): Attachment
    {
        $attachment = $this->findActiveByUuidForApp($appCode, $uuid);

        $attachment->forceFill([
            'status' => 'deleted',
            'deleted_at' => now(),
        ])->save();

        return $attachment;
    }

    private function findConfiguredModule(
        string $appCode,
        string $moduleCode,
        string $attachType
    ): AttachmentModule {
        $client = config("upload-service.clients.{$appCode}");

        if (! $client || ! ($client['active'] ?? false)) {
            throw ValidationException::withMessages([
                'app_code' => 'Invalid or inactive app client.',
            ]);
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

        $this->pathResolver->getStorageRoot($module->storage_root_code);

        return $module;
    }
}