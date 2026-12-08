<?php

namespace App\Services;

use App\Enums\QueueStatus;
use App\Models\Queue;
use App\Models\QueueStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueStatusService
{
    public function update(Queue $queue, User $user, string $nextStatus): Queue
    {
        $isAdmin = $user->hasRole('admin');
        abort_unless($isAdmin || $user->hasRole('dokter'), 403, 'Hanya dokter atau admin yang dapat mengubah status antrean.');

        return DB::transaction(function () use ($queue, $user, $nextStatus, $isAdmin) {
            $queue = Queue::query()->lockForUpdate()->findOrFail($queue->id);
            if (! $isAdmin) {
                $belongsToDoctor = $queue->registration()
                    ->whereHas('schedule.doctor', fn ($query) => $query->where('user_id', $user->id))
                    ->exists();
                abort_unless($belongsToDoctor, 403, 'Antrean ini bukan pasien dokter yang sedang login.');
            }

            $queue->loadMissing('registration');
            $current = $queue->effectiveStatus();
            if (! in_array($nextStatus, QueueStatus::transisiDari($current, $isAdmin), true)) {
                throw ValidationException::withMessages([
                    'status' => "Perubahan status dari {$current} ke {$nextStatus} tidak diizinkan.",
                ]);
            }

            $legacyStatus = QueueStatus::from($nextStatus)->legacyValue();
            $queue->update([
                'status' => $legacyStatus,
                'status_detail' => $nextStatus,
            ]);
            $queue->registration->update(['status' => $legacyStatus]);
            QueueStatusLog::create([
                'queue_id' => $queue->id,
                'changed_by' => $user->id,
                'status_lama' => $current,
                'status_baru' => $nextStatus,
            ]);

            return $queue->fresh()->load([
                'registration.patient',
                'registration.schedule.doctor',
                'registration.branch',
                'statusLogs.changedBy',
            ]);
        });
    }
}
