<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Services\TusAttachmentFinalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use TusPhp\Cache\FileStore;
use TusPhp\Events\TusEvent;
use TusPhp\Tus\Server as TusServer;

class TusUploadController extends Controller
{
    public function __construct(
        private readonly TusAttachmentFinalizer $finalizer,
    ) {
    }

    public function handle(Request $request)
    {
        $appCode = $this->getAppCode($request);

        $uploadDir = config('upload-service.tus.temp_path');
        $cacheDir = rtrim(config('upload-service.tus.cache_path'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        File::ensureDirectoryExists($uploadDir);
        File::ensureDirectoryExists($cacheDir);

        $server = new TusServer(new FileStore($cacheDir));

        $server
            ->setApiPath(config('upload-service.tus.api_path', '/api/upload/tus'))
            ->setUploadDir($uploadDir);

        $maxUploadSize = (int) config('upload-service.tus.max_upload_size_bytes', 0);

        if ($maxUploadSize > 0) {
            $server->setMaxUploadSize($maxUploadSize);
        }

        $server->event()->addListener(
            'tus-server.upload.complete',
            function (TusEvent $event) use ($appCode): void {
                $fileDetails = $event->getFile()->details();

                $this->finalizer->finalize(
                    appCode: $appCode,
                    fileDetails: $fileDetails,
                );
            }
        );

        return $server->serve();
    }

    public function showByUploadKey(Request $request, string $uploadKey): JsonResponse
    {
        $appCode = $this->getAppCode($request);

        $attachment = Attachment::query()
            ->where('app_code', $appCode)
            ->where('tus_upload_key', $uploadKey)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->first();

        if (! $attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment is not completed yet or was not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatAttachment($attachment),
        ]);
    }

    public function showByClientUploadId(Request $request, string $clientUploadId): JsonResponse
    {
        $appCode = $this->getAppCode($request);

        $attachment = Attachment::query()
            ->where('app_code', $appCode)
            ->where('client_upload_id', $clientUploadId)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->first();

        if (! $attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment is not completed yet or was not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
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
            'upload_driver' => $attachment->upload_driver,
            'tus_upload_key' => $attachment->tus_upload_key,
            'client_upload_id' => $attachment->client_upload_id,
            'metadata' => $attachment->metadata,

            'uploaded_at' => optional($attachment->uploaded_at)->toISOString(),
            'deleted_at' => optional($attachment->deleted_at)->toISOString(),
            'created_at' => optional($attachment->created_at)->toISOString(),
        ];
    }
}