<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStat extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'date';

    protected $keyType = 'string';

    protected $fillable = [
        'date',
        'users',
        'subscriptions',
        'filtered',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
