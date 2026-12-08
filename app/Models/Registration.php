<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Registration extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['tanggal_daftar' => 'datetime']; }
    public function patient() { return $this->belongsTo(Patient::class); }
    public function schedule() { return $this->belongsTo(Schedule::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function queue() { return $this->hasOne(Queue::class); }
    public function payment() { return $this->hasOne(Payment::class); }
    public function medicalRecords() { return $this->hasMany(MedicalRecord::class); }
}
