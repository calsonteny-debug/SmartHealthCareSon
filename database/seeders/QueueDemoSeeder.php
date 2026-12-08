<?php

namespace Database\Seeders;

use App\Enums\QueueStatus;
use App\Models\{Doctor, Queue, Registration, Schedule, User};
use Illuminate\Database\Seeder;

class QueueDemoSeeder extends Seeder
{
    public function run(): void
    {
        $patient = User::where('username', 'pasien')->firstOrFail()->patient()->firstOrFail();
        $doctor = Doctor::whereHas('user', fn ($query) => $query->where('username', 'dokter1'))->firstOrFail();
        $schedule = Schedule::where('doctor_id', $doctor->id)
            ->whereDate('tanggal', today())
            ->orderBy('jam_mulai')
            ->first();

        if (! $schedule) {
            $schedule = Schedule::firstOrCreate(
                ['doctor_id' => $doctor->id, 'tanggal' => today()->toDateString(), 'jam_mulai' => '08:00'],
                ['branch_id' => $doctor->branch_id, 'jam_selesai' => '12:00', 'kuota' => 20]
            );
        }

        $registration = Registration::where('patient_id', $patient->id)
            ->where('schedule_id', $schedule->id)
            ->whereNotIn('status', [QueueStatus::Dibatalkan->legacyValue(), 'perlu_jadwal_ulang'])
            ->first();

        if (! $registration) {
            $registration = Registration::create([
                'patient_id' => $patient->id,
                'schedule_id' => $schedule->id,
                'branch_id' => $schedule->branch_id,
                'tanggal_daftar' => now(),
                'status' => QueueStatus::Menunggu->legacyValue(),
            ]);
        }

        if ($registration->queue) {
            return;
        }

        $sequence = Queue::whereHas('registration', fn ($query) => $query->where('schedule_id', $schedule->id))->count() + 1;
        Queue::create([
            'registration_id' => $registration->id,
            'nomor_antrean' => sprintf('B%d-%03d', $schedule->branch_id, $sequence),
            'status' => QueueStatus::Menunggu->legacyValue(),
            'status_detail' => QueueStatus::Menunggu->value,
        ]);
    }
}
