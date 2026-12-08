<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('branch_id')->constrained('branches');
            $t->foreignId('specialty_id')->constrained('specialties');
            $t->string('nama_dokter', 100);
            $t->string('no_sip', 40)->unique();
            $t->timestamps();
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('no_rm', 20)->unique();      // identitas tunggal lintas cabang
            $t->string('nama', 100);
            $t->char('nik', 16)->unique();          // kunci anti-duplikasi
            $t->date('tgl_lahir');
            $t->enum('jenis_kelamin', ['L', 'P']);
            $t->string('alamat');
            $t->string('no_hp', 20);
            $t->timestamps();
        });
        Schema::create('schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('doctor_id')->constrained('doctors');
            $t->foreignId('branch_id')->constrained('branches');
            $t->date('tanggal')->index();
            $t->time('jam_mulai');
            $t->time('jam_selesai');
            $t->unsignedSmallInteger('kuota')->default(30);
            $t->enum('status', ['aktif', 'berubah', 'dibatalkan'])->default('aktif');
            $t->timestamps();
        });
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained('patients');
            $t->foreignId('schedule_id')->constrained('schedules');
            $t->foreignId('branch_id')->constrained('branches');
            $t->dateTime('tanggal_daftar');
            $t->enum('status', ['menunggu', 'dipanggil', 'selesai', 'batal', 'perlu_jadwal_ulang'])->default('menunggu');
            $t->timestamps();
            $t->index(['schedule_id', 'status']);
        });
        Schema::create('queues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $t->string('nomor_antrean', 12);
            $t->enum('status', ['menunggu', 'dipanggil', 'selesai', 'batal'])->default('menunggu');
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $t->enum('metode_bayar', ['tunai', 'transfer', 'bpjs']);
            $t->unsignedBigInteger('jumlah');
            $t->enum('status', ['lunas', 'pending_bpjs', 'gagal'])->default('lunas');
            $t->string('bpjs_reference', 40)->nullable();
            $t->dateTime('tanggal_bayar')->nullable();
            $t->timestamps();
        });
        Schema::create('medical_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->constrained('registrations');
            $t->foreignId('doctor_id')->constrained('doctors');
            $t->text('diagnosis');
            $t->text('tindakan')->nullable();
            $t->text('catatan')->nullable();
            $t->timestamps();
        });
        Schema::create('medicines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained('branches');
            $t->string('nama_obat', 100);
            $t->unsignedInteger('stok')->default(0);
            $t->string('satuan', 20);
            $t->timestamps();
            $t->unique(['branch_id', 'nama_obat']);
        });
        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('medical_record_id')->constrained('medical_records')->cascadeOnDelete();
            $t->date('tanggal');
            $t->string('keterangan')->nullable();
            $t->timestamps();
        });
        Schema::create('prescription_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $t->foreignId('medicine_id')->constrained('medicines');
            $t->unsignedInteger('jumlah');
            $t->string('dosis', 60);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['prescription_details', 'prescriptions', 'medicines', 'medical_records', 'payments', 'queues', 'registrations', 'schedules', 'patients', 'doctors'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
