<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Schedule extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['tanggal' => 'date:Y-m-d']; }
    public function doctor() { return $this->belongsTo(Doctor::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function registrations() { return $this->hasMany(Registration::class); }
}
