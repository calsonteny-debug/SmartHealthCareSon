<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('queues', 'status_detail')) {
            Schema::table('queues', function (Blueprint $table) {
                $table->string('status_detail', 32)->nullable();
            });
        }

        DB::table('queues')->whereNull('status_detail')->update([
            'status_detail' => DB::raw('status'),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('queues', 'status_detail')) {
            Schema::table('queues', function (Blueprint $table) {
                $table->dropColumn('status_detail');
            });
        }
    }
};
