<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Models\ApiLog;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['throttle:60,1', 'auth:sanctum'])->group(function () {
    Route::post('/data', [ApiController::class, 'getData']);
});

Route::get('/monitoring', function () {
    $totalRequests = ApiLog::count();
    $totalErrors = ApiLog::where('is_error', true)->count();

    return response()->json([
        'metrics' => [
            'traffic' => [
                'total_requests'       => $totalRequests,
                'requests_last_minute' => ApiLog::where('created_at', '>=', now()->subMinute())->count(),
            ],
            'latency' => [
                'average_ms' => round(ApiLog::avg('latency_ms') ?? 0, 2),
                'max_ms'     => round(ApiLog::max('latency_ms') ?? 0, 2),
            ],
            'errors' => [
                'total_errors'   => $totalErrors,
                'error_rate_pct' => $totalRequests > 0 ? round(($totalErrors / $totalRequests) * 100, 2) : 0,
            ],
            'saturation' => [
                'avg_memory_mb'   => round(ApiLog::avg('memory_mb') ?? 0, 2),
                'max_memory_mb'   => round(ApiLog::max('memory_mb') ?? 0, 2),
                'latest_cpu_load' => ApiLog::latest()->value('cpu_load'),
            ],
        ],
        'recent_logs' => ApiLog::latest()->take(20)->get(),
    ]);
});