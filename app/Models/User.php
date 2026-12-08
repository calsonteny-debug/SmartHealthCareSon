<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token', 'api_token'];
    protected function casts(): array { return ['password' => 'hashed']; }

    public function role() { return $this->belongsTo(Role::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function patient() { return $this->hasOne(Patient::class); }
    public function doctor() { return $this->hasOne(Doctor::class); }
    public function hasRole(string ...$roles): bool { return in_array($this->role?->nama_role, $roles, true); }
}
