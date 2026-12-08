<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('queue_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_id')->constrained('queues')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_lama', 32);
            $table->string('status_baru', 32);
            $table->timestamps();
            $table->index(['queue_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_status_logs');
    }
};
