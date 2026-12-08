<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Prescription extends Model
{
    public const MENUNGGU = 'menunggu';
    public const DISERAHKAN = 'diserahkan';

    protected $guarded = [];
    protected function casts(): array { return ['tanggal' => 'date', 'diserahkan_at' => 'datetime']; }
    public function medicalRecord() { return $this->belongsTo(MedicalRecord::class, 'medical_record_id'); }
    public function details() { return $this->hasMany(PrescriptionDetail::class); }
    public function dispenser() { return $this->belongsTo(User::class, 'diserahkan_by'); }

    /** Cabang tempat resep dibuat (dari pendaftaran pasien). */
    public function branchId(): ?int
    {
        return $this->medicalRecord?->registration?->branch_id;
    }
}
