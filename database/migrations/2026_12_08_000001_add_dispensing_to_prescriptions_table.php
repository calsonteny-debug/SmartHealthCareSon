<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Status penyerahan obat oleh farmasi (stok sudah dikurangi saat dokter menulis resep).
return new class extends Migration {
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $t) {
            $t->string('status', 20)->default('menunggu')->index();
            $t->dateTime('diserahkan_at')->nullable();
            $t->unsignedBigInteger('diserahkan_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $t) {
            $t->dropIndex(['status']);
            $t->dropColumn(['status', 'diserahkan_at', 'diserahkan_by']);
        });
    }
};
