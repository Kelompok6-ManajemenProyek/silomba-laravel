<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = [
        'nama', 'username', 'email', 'no_whatsapp', 'organisasi', 'alasan', 'nim',
        'foto', 'password', 'role', 'status', 'catatan_status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function lomba(): HasMany
    {
        return $this->hasMany(Lomba::class, 'pic_id');
    }

    public function isAkama(): bool
    {
        return $this->role === 'akama';
    }

    public function isPic(): bool
    {
        return $this->role === 'pic';
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }
}
