<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Doctor extends Model
{
    protected $guarded = [];
    public function user() { return $this->belongsTo(User::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function specialty() { return $this->belongsTo(Specialty::class); }
    public function schedules() { return $this->hasMany(Schedule::class); }
}
