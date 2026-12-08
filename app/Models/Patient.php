<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Patient extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['tgl_lahir' => 'date']; }
    public function registrations() { return $this->hasMany(Registration::class); }

    /** Nomor RM tunggal lintas cabang, mis. RM-2026-000123. */
    public static function nextRm(): string
    {
        return sprintf('RM-%s-%06d', now()->year, (static::max('id') ?? 0) + 1);
    }
}
