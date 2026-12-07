<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Career extends Model
{
    use SoftDeletes;

    protected $table      = 'main.career';
    protected $primaryKey = 'codcareer';

    protected $fillable = [
        'name_large',
        'name_short',
        'status',
    ];

    protected $hidden = ['created_at', 'updated_at'];
}
