<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ApiLog;
use Symfony\Component\HttpFoundation\Response;

class ApiMonitorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        if ($request->is('api/*')) {
            $latencyMs = round((microtime(true) - $startTime) * 1000, 2);
            $memoryMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
            $cpuLoad = function_exists('sys_getloadavg') ? (sys_getloadavg()[0] ?? null) : null;

            $statusCode = $response->getStatusCode();
            $isError = $statusCode >= 400;

            $errorMessage = null;
            if ($isError) {
                $content = json_decode($response->getContent(), true);
                $errorMessage = $content['message'] ?? ('HTTP Error ' . $statusCode);
            }

            if (!$request->is('api/monitoring*')) {
                ApiLog::create([
                    'method'        => $request->method(),
                    'endpoint'      => $request->path(),
                    'status_code'   => $statusCode,
                    'latency_ms'    => $latencyMs,
                    'memory_mb'     => $memoryMb,
                    'cpu_load'      => $cpuLoad,
                    'is_error'      => $isError,
                    'error_message' => $errorMessage,
                    'ip_address'    => $request->ip(),
                ]);
            }

            $response->headers->set('X-Response-Time-Ms', $latencyMs);
        }

        return $response;
    }
}