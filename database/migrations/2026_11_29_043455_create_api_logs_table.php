<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
  public function up(): void
{
    Schema::create('api_logs', function (Blueprint $table) {
        $table->id();
        $table->string('method', 10);
        $table->string('endpoint');
        $table->integer('status_code');
        $table->float('latency_ms');               // Metrik Latency
        $table->float('memory_mb');                // Metrik Saturation (RAM)
        $table->float('cpu_load')->nullable();     // Metrik Saturation (CPU)
        $table->boolean('is_error')->default(false); // Metrik Errors
        $table->string('ip_address', 45)->nullable();
        $table->timestamps();                      // Sekaligus untuk hitung Traffic per waktu
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
