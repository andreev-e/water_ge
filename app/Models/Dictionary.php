<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dictionary extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'name_en',
        'name_ru',
    ];
}
