<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAppClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $appCodeHeader = config('upload-service.headers.app_code', 'X-App-Code');
        $secretHeader = config('upload-service.headers.secret', 'X-Upload-Service-Key');

        $appCode = $request->header($appCodeHeader);
        $incomingSecret = $request->header($secretHeader);

        if (! $appCode || ! $incomingSecret) {
            return response()->json([
                'success' => false,
                'message' => 'Missing upload service authentication headers.',
            ], 401);
        }

        $client = config("upload-service.clients.{$appCode}");

        if (! $client || ! ($client['active'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or inactive app client.',
            ], 401);
        }

        $expectedSecret = $client['secret'] ?? null;

        // if (! $expectedSecret || ! hash_equals($expectedSecret, $incomingSecret)) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Invalid upload service secret.',
        //     ], 401);
        // }

        // $allowedIps = $client['allowed_ips'] ?? [];

        // if (! empty($allowedIps) && ! in_array($request->ip(), $allowedIps, true)) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'IP address is not allowed for this app client.',
        //     ], 403);
        // }

        $request->attributes->set('app_code', $appCode);
        $request->attributes->set('app_client', $client);

        return $next($request);
    }
}