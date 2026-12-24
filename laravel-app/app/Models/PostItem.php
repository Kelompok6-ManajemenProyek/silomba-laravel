<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostItem extends Model
{
    protected $table = 'post_item';

    public $timestamps = false;

    protected $guarded = ['id'];
}
