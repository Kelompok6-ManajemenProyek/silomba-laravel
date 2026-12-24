<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dibaca_at' => 'datetime', 'created_at' => 'datetime'];
    }
}
