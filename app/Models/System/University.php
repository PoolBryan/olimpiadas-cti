<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class University extends Model
{
    use SoftDeletes;

    protected $table      = 'system.universities';
    protected $primaryKey = 'coduniversity';

    protected $fillable = [
        'name',
        'description',
        'logo',
        'logo_server',
        'director',
    ];

    protected $appends = ['logo_url'];

    public function getLogoUrlAttribute()
    {
        if (!$this->logo) {
            return asset('img/logo_default.webp');
        }

        return files_url($this->logo, $this->logo_server);
    }
}
