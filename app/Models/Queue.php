<?php
namespace App\Models;

use App\Enums\QueueStatus;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Queue extends Model
{
    protected $guarded = [];

    public function registration() { return $this->belongsTo(Registration::class); }

    public function statusLogs()
    {
        return $this->hasMany(QueueStatusLog::class)->latest();
    }

    public function effectiveStatus(): string
    {
        $status = $this->status_detail ?? $this->status;
        return $status === QueueStatus::Dibatalkan->legacyValue() ? QueueStatus::Dibatalkan->value : $status;
    }

    public function statusLabel(): string
    {
        return QueueStatus::tryFrom($this->effectiveStatus())?->label() ?? $this->effectiveStatus();
    }

    public function availableTransitions(bool $admin = false): array
    {
        return QueueStatus::transisiDari($this->effectiveStatus(), $admin);
    }

    public function scopeUntukDokter(Builder $query, Doctor|int $doctor): Builder
    {
        $doctorId = $doctor instanceof Doctor ? $doctor->getKey() : $doctor;

        return $query->whereHas('registration.schedule', fn ($schedule) => $schedule->where('doctor_id', $doctorId));
    }

    public function scopeHariIni(Builder $query): Builder
    {
        return $query->whereHas('registration.schedule', fn ($schedule) => $schedule->whereDate('tanggal', today()));
    }

    public function scopeMendatang(Builder $query, int $hariKeDepan = 14): Builder
    {
        $hariIni = today();

        return $query->whereHas('registration.schedule', fn ($schedule) => $schedule
            ->whereDate('tanggal', '>', $hariIni)
            ->whereDate('tanggal', '<=', $hariIni->copy()->addDays($hariKeDepan)));
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_detail', QueueStatus::aktif());
    }
}
