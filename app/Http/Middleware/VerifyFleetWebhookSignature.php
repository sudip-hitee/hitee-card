<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyFleetWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.fleet.webhook_secret', '');
        if ($secret === '') {
            return apiResponse(false, 'Fleet integration is not configured', '', 503);
        }

        $timestamp = (string) $request->header('X-Fleet-Timestamp', '');
        $signature = (string) $request->header('X-Fleet-Signature', '');
        if ($timestamp === '' || $signature === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return apiResponse(false, 'Invalid fleet webhook signature', '', 401);
        }

        $expected = hash_hmac('sha256', $timestamp.$request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return apiResponse(false, 'Invalid fleet webhook signature', '', 401);
        }

        return $next($request);
    }
}
