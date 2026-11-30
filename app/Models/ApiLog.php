<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $fillable = [
        'method',
        'endpoint',
        'status_code',
        'latency_ms',
        'memory_mb',
        'cpu_load',
        'is_error',
        'error_message',
        'ip_address',
    ];
}