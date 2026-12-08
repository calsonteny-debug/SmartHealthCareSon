<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MedicalRecord extends Model
{
    protected $guarded = [];
    public function registration() { return $this->belongsTo(Registration::class); }
    public function doctor() { return $this->belongsTo(Doctor::class); }
    public function prescription() { return $this->hasOne(Prescription::class); }
}
