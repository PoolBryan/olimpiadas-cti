<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assistance extends Model
{
    use SoftDeletes;

    protected $table = 'system.assistance';
    protected $primaryKey = 'codassistance';
    protected $fillable = [
        'codassistance_session',
        'codstudent',
        'time_entry',
        'status',
        'observation',

        // SALIDA
        'time_exit',
        'status_exit',
        'observation_exit',
    ];

    public function assistance_session()
    {
        return $this->belongsTo(AssistanceSession::class, 'codassistance_session', 'codassistance_session');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'codstudent', 'codstudent');
    }
}
