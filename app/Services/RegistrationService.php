<?php
namespace App\Services;

use App\Enums\QueueStatus;
use App\Models\{Patient, Queue, QueueStatusLog, Registration, Schedule, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    /**
     * Daftarkan pasien ke jadwal dokter dan buat nomor antrean.
     * Transaksi + lockForUpdate mencegah nomor antrean ganda saat pendaftaran bersamaan.
     */
    public function register(Patient $patient, int $scheduleId): Registration
    {
        return DB::transaction(function () use ($patient, $scheduleId) {
            $schedule = Schedule::lockForUpdate()->findOrFail($scheduleId);

            if ($schedule->status !== 'aktif') {
                throw ValidationException::withMessages(['schedule_id' => 'Jadwal dokter tidak tersedia atau sedang berubah.']);
            }
            if ($schedule->tanggal->isPast() && ! $schedule->tanggal->isToday()) {
                throw ValidationException::withMessages(['schedule_id' => 'Jadwal sudah lewat.']);
            }
            $duplicate = Registration::where('patient_id', $patient->id)
                ->where('schedule_id', $schedule->id)
                ->where('status', '!=', QueueStatus::Dibatalkan->legacyValue())->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['schedule_id' => 'Pasien sudah terdaftar pada jadwal ini.']);
            }
            // antrean batal tetap dihitung agar nomor tidak dipakai ulang
            $urutan = Queue::whereHas('registration', fn ($q) => $q->where('schedule_id', $schedule->id))->count();
            if ($urutan >= $schedule->kuota) {
                throw ValidationException::withMessages(['schedule_id' => 'Kuota jadwal sudah penuh.']);
            }

            $reg = Registration::create([
                'patient_id' => $patient->id,
                'schedule_id' => $schedule->id,
                'branch_id' => $schedule->branch_id,
                'tanggal_daftar' => now(),
                'status' => QueueStatus::Menunggu->legacyValue(),
            ]);
            Queue::create([
                'registration_id' => $reg->id,
                'nomor_antrean' => sprintf('B%d-%03d', $schedule->branch_id, $urutan + 1),
                'status' => QueueStatus::Menunggu->legacyValue(),
                'status_detail' => QueueStatus::Menunggu->value,
            ]);

            return $reg->load(['queue', 'schedule.doctor', 'branch']);
        });
    }

    /** Jadwal berubah/dibatalkan -> pendaftar aktif diminta memilih jadwal ulang. */
    public function updateScheduleStatus(Schedule $schedule, string $status, ?User $actor = null): int
    {
        return DB::transaction(function () use ($schedule, $status, $actor) {
            $schedule->update(['status' => $status]);
            if ($status === 'aktif') {
                return 0;
            }
            $ids = $schedule->registrations()->where('status', QueueStatus::Menunggu->legacyValue())->pluck('id');
            Registration::whereIn('id', $ids)->update(['status' => 'perlu_jadwal_ulang']);
            $queues = Queue::whereIn('registration_id', $ids)->get();
            foreach ($queues as $queue) {
                $oldStatus = $queue->effectiveStatus();
                $queue->update([
                    'status' => QueueStatus::Dibatalkan->legacyValue(),
                    'status_detail' => QueueStatus::Dibatalkan->value,
                ]);
                QueueStatusLog::create([
                    'queue_id' => $queue->id,
                    'changed_by' => $actor?->id,
                    'status_lama' => $oldStatus,
                    'status_baru' => QueueStatus::Dibatalkan->value,
                ]);
            }
            return $ids->count();
        });
    }
}
