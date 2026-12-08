<?php
namespace App\Services;

use App\Enums\QueueStatus;
use App\Models\{Doctor, Medicine, MedicalRecord, QueueStatusLog, Registration};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordService
{
    /** Simpan rekam medis + resep, kurangi stok obat, tutup antrean. Semua atomik. */
    public function create(Registration $reg, Doctor $doctor, array $data): MedicalRecord
    {
        if ($reg->schedule->doctor_id !== $doctor->id) {
            abort(403, 'Pasien ini bukan pasien Anda.');
        }
        return DB::transaction(function () use ($reg, $doctor, $data) {
            $record = MedicalRecord::create([
                'registration_id' => $reg->id, 'doctor_id' => $doctor->id,
                'diagnosis' => $data['diagnosis'], 'tindakan' => $data['tindakan'] ?? null, 'catatan' => $data['catatan'] ?? null,
            ]);
            if (! empty($data['items'])) {
                $resep = $record->prescription()->create(['tanggal' => now()->toDateString(), 'keterangan' => $data['catatan'] ?? null]);
                foreach ($data['items'] as $i => $item) {
                    $obat = Medicine::lockForUpdate()->findOrFail($item['medicine_id']);
                    if ($obat->branch_id !== $reg->branch_id || $obat->stok < $item['jumlah']) {
                        throw ValidationException::withMessages(["items.$i.jumlah" => "Stok {$obat->nama_obat} tidak mencukupi di cabang ini."]);
                    }
                    $obat->decrement('stok', $item['jumlah']);
                    $resep->details()->create(['medicine_id' => $obat->id, 'jumlah' => $item['jumlah'], 'dosis' => $item['dosis']]);
                }
            }
            $reg->update(['status' => QueueStatus::Selesai->legacyValue()]);
            if ($reg->queue) {
                $oldStatus = $reg->queue->effectiveStatus();
                $reg->queue->update([
                    'status' => QueueStatus::Selesai->legacyValue(),
                    'status_detail' => QueueStatus::Selesai->value,
                ]);
                if ($oldStatus !== QueueStatus::Selesai->value) {
                    QueueStatusLog::create([
                        'queue_id' => $reg->queue->id,
                        'changed_by' => $doctor->user_id,
                        'status_lama' => $oldStatus,
                        'status_baru' => QueueStatus::Selesai->value,
                    ]);
                }
            }
            return $record->load('prescription.details.medicine');
        });
    }

    public static function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string', 'max:2000'],
            'tindakan' => ['nullable', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.dosis' => ['required', 'string', 'max:60'],
        ];
    }
}
