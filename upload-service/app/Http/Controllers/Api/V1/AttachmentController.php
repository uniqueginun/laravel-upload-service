<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $appCode = $this->getAppCode($request);

        $validated = $request->validate([
            'module_code' => ['required', 'string', 'max:100'],
            'attach_type' => ['required', 'string', 'max:100'],
            'attach_id' => ['required', 'string', 'max:100'],

            'files' => ['required'],
            'files.*' => ['file'],

            'metadata' => ['nullable', 'array'],
        ]);

        $files = $request->file('files');

        if (! is_array($files)) {
            $files = [$files];
        }

        try {
            $attachments = $this->attachmentService->uploadMany(
                appCode: $appCode,
                payload: $validated,
                files: $files,
            );

            return response()->json([
                'success' => true,
                'message' => 'Files uploaded successfully.',
                'data' => collect($attachments)->map(
                    fn(Attachment $attachment) => $this->formatAttachment($attachment)
                )->values(),
            ], 201);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload files.',
            ], 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $appCode = $this->getAppCode($request);

        $validated = $request->validate([
            'module_code' => ['required', 'string', 'max:100'],
            'attach_type' => ['required', 'string', 'max:100'],
            'attach_id' => ['required', 'string', 'max:100'],
        ]);

        $attachments = $this->attachmentService->listForRecord(
            appCode: $appCode,
            filters: $validated,
        );

        return response()->json([
            'success' => true,
            'data' => $attachments->map(
                fn(Attachment $attachment) => $this->formatAttachment($attachment)
            )->values(),
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $appCode = $this->getAppCode($request);

        $attachment = $this->attachmentService->findActiveByUuidForApp(
            appCode: $appCode,
            uuid: $uuid,
        );

        return response()->json([
            'success' => true,
            'data' => $this->formatAttachment($attachment),
        ]);
    }

    public function download(Request $request, string $uuid): BinaryFileResponse|JsonResponse
    {
        $appCode = $this->getAppCode($request);

        try {
            $attachment = $this->attachmentService->findActiveByUuidForApp(
                appCode: $appCode,
                uuid: $uuid,
            );

            $absolutePath = $this->attachmentService->getAbsolutePath($attachment);

            $headers = [
                'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
                'X-Attachment-UUID' => $attachment->uuid,
            ];

            return response()->download(
                file: $absolutePath,
                name: $this->safeDownloadName($attachment),
                headers: $headers
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Failed to download attachment.',
            ], 500);
        }
    }

    public function view(Request $request, string $uuid): BinaryFileResponse|JsonResponse
    {
        $appCode = $this->getAppCode($request);

        try {
            $attachment = $this->attachmentService->findActiveByUuidForApp(
                appCode: $appCode,
                uuid: $uuid,
            );

            $absolutePath = $this->attachmentService->getAbsolutePath($attachment);

            return response()->file($absolutePath, [
                'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
                'X-Attachment-UUID' => $attachment->uuid,
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Failed to display attachment.',
            ], 500);
        }
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $appCode = $this->getAppCode($request);

        $attachment = $this->attachmentService->softDelete(
            appCode: $appCode,
            uuid: $uuid,
        );

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully.',
            'data' => $this->formatAttachment($attachment),
        ]);
    }

    private function getAppCode(Request $request): string
    {
        $appCode = $request->attributes->get('app_code');

        if (! $appCode) {
            throw ValidationException::withMessages([
                'app_code' => 'App code was not resolved from middleware.',
            ]);
        }

        return $appCode;
    }

    private function formatAttachment(Attachment $attachment): array
    {
        return [
            'uuid' => $attachment->uuid,
            'app_code' => $attachment->app_code,
            'module_code' => $attachment->module_code,
            'attach_type' => $attachment->attach_type,
            'attach_id' => $attachment->attach_id,

            'original_filename' => $attachment->original_filename,
            'stored_filename' => $attachment->stored_filename,
            'extension' => $attachment->extension,
            'mime_type' => $attachment->mime_type,
            'size_bytes' => $attachment->size_bytes,
            'checksum_sha256' => $attachment->checksum_sha256,

            'status' => $attachment->status,
            'metadata' => $attachment->metadata,

            'uploaded_at' => optional($attachment->uploaded_at)->toISOString(),
            'deleted_at' => optional($attachment->deleted_at)->toISOString(),
            'created_at' => optional($attachment->created_at)->toISOString(),
        ];
    }

    private function safeDownloadName(Attachment $attachment): string
    {
        $filename = $attachment->original_filename ?: "{$attachment->uuid}.{$attachment->extension}";

        // Symfony download response prefers ASCII-safe filenames.
        $filename = preg_replace('/[^\x20-\x7E]/', '_', $filename);

        return $filename ?: "{$attachment->uuid}.bin";
    }

    public function stream(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $appCode = $this->getAppCode($request);

        try {
            $attachment = $this->attachmentService->findActiveByUuidForApp(
                appCode: $appCode,
                uuid: $uuid,
            );

            $absolutePath = $this->attachmentService->getAbsolutePath($attachment);

            $headers = [
                'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
                'Content-Length' => (string) filesize($absolutePath),
                'Content-Disposition' => 'attachment; filename="' . $this->safeDownloadName($attachment) . '"',
                'X-Attachment-UUID' => $attachment->uuid,
            ];

            return response()->stream(function () use ($absolutePath): void {
                $handle = fopen($absolutePath, 'rb');

                while (! feof($handle)) {
                    echo fread($handle, 1024 * 1024 * 4); // 4 MB chunks
                    flush();
                }

                fclose($handle);
            }, 200, $headers);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Failed to stream attachment.',
            ], 500);
        }
    }
}
