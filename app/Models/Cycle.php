<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cycle extends Model
{
    use SoftDeletes;

    protected $table      = 'main.cycle';
    protected $primaryKey = 'codcycle';

    protected $fillable = [
        'name_large',
        'name_short',
        'order',
    ];

    protected $hidden = ['created_at', 'updated_at'];
}
