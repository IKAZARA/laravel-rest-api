<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_logs', function (Blueprint $table) {$table->string('error_message')->nullable()->after('is_error');
        });
    }

    public function down(): void
    {
        Schema::table('api_logs', function (Blueprint $table) {$table->dropColumn('error_message');
        });
    }
};