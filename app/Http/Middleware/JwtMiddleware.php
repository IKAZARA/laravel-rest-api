<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token || !str_contains($token, '.')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Bearer Token tidak valid!'
            ], 401);
        }

        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return response()->json(['status' => 'error', 'message' => 'Format token salah.'], 401);
        }

        [$payload, $signature] = $parts;

        $expectedSignature = hash_hmac('sha256', $payload, 'kunci-rahasia-uts');
        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Unauthorized: Token palsu atau telah dimanipulasi!'
            ], 401);
        }

        $data = json_decode(base64_decode($payload), true);
        if (!isset($data['exp']) || $data['exp'] < now()->timestamp) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Unauthorized: Token sudah EXPIRED! Silakan request token baru.'
            ], 401);
        }

        return $next($request);
    }
}