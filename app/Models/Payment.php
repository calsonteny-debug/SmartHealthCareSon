<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['tanggal_bayar' => 'datetime']; }
    public function registration() { return $this->belongsTo(Registration::class); }
}
