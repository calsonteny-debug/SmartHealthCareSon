<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Prescription extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['tanggal' => 'date']; }
    public function medicalRecord() { return $this->belongsTo(MedicalRecord::class, 'medical_record_id'); }
    public function details() { return $this->hasMany(PrescriptionDetail::class); }
}
