<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostLampiran extends Model
{
    protected $table = 'post_lampiran';

    protected $guarded = ['id'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(LombaPost::class, 'post_id');
    }
}
