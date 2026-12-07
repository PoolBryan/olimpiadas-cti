<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Justification extends Model
{
    use SoftDeletes;

    protected $table      = 'system.justification';
    protected $primaryKey = 'codjustification';

    protected $fillable = [
        'codstudent',
        'codcourse',
        'dni',
        'reason',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'codstudent', 'codstudent');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'codcourse', 'codcourse');
    }
}
