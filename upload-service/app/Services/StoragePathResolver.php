<?php

namespace App\Services;

use App\Models\AttachmentModule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoragePathResolver
{
    public function getStorageRoot(string $storageRootCode): array
    {
        $root = config("upload-service.storage_roots.{$storageRootCode}");

        if (! $root) {
            throw ValidationException::withMessages([
                'storage_root' => "Storage root [{$storageRootCode}] is not configured.",
            ]);
        }

        if (! ($root['active'] ?? false)) {
            throw ValidationException::withMessages([
                'storage_root' => "Storage root [{$storageRootCode}] is inactive.",
            ]);
        }

        if ($root['read_only'] ?? false) {
            throw ValidationException::withMessages([
                'storage_root' => "Storage root [{$storageRootCode}] is read-only.",
            ]);
        }

        if (empty($root['base_path'])) {
            throw ValidationException::withMessages([
                'storage_root' => "Storage root [{$storageRootCode}] has no base path.",
            ]);
        }

        return $root;
    }

    public function getBasePath(string $storageRootCode): string
    {
        $root = $this->getStorageRoot($storageRootCode);

        return rtrim($root['base_path'], '/');
    }

    public function resolveRelativePath(
        string $appCode,
        AttachmentModule $module,
        string $uuid,
        string $extension,
    ): string {
        $pattern = $this->getPathPattern($module);

        $extension = strtolower(trim($extension, '.'));

        $replacements = [
            '{app_code}' => $this->cleanSegment($appCode),
            '{module_code}' => $this->cleanSegment($module->module_code),
            '{attach_type}' => $this->cleanSegment($module->attach_type),
            '{uuid}' => $uuid,
            '{extension}' => $extension,
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $pattern
        );
    }

    public function absolutePath(string $storageRootCode, string $relativePath): string
    {
        return $this->getBasePath($storageRootCode) . '/' . ltrim($relativePath, '/');
    }

    public function ensureDirectoryForFile(string $absolutePath): void
    {
        $directory = dirname($absolutePath);

        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0775, true);
        }

        if (! File::isDirectory($directory)) {
            throw ValidationException::withMessages([
                'storage' => "Target path [{$directory}] is not a directory.",
            ]);
        }

        if (! is_writable($directory)) {
            throw ValidationException::withMessages([
                'storage' => "Target directory [{$directory}] is not writable.",
            ]);
        }
    }

    public function assertFileExists(string $absolutePath): void
    {
        if (! File::exists($absolutePath) || ! File::isFile($absolutePath)) {
            throw ValidationException::withMessages([
                'file' => 'Physical file does not exist on storage.',
            ]);
        }
    }

    private function getPathPattern(AttachmentModule $module): string
    {
        $modulePattern = $module->path_template['pattern'] ?? null;

        return $modulePattern ?: config(
            'upload-service.path_pattern',
            '{app_code}/{module_code}/{attach_type}/{uuid}.{extension}'
        );
    }

    private function cleanSegment(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->replace(['\\', '/', '..'], '-')
            ->replaceMatches('/[^a-z0-9_\-]/', '-')
            ->replaceMatches('/-+/', '-')
            ->trim('-')
            ->toString();
    }
}