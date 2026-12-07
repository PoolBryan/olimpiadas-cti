<?php
// app/Models/System/GradeSchedule.php

namespace App\Models\System;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    use SoftDeletes;

    protected $table      = 'system.enrollment';
    protected $primaryKey = 'codenrollment';

    protected $fillable = [
        'codstudent',
        'codcourse',
        'codperiod',
        'status',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'codstudent', 'codstudent');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'codcourse', 'codcourse');
    }

    public function period()
    {
        return $this->belongsTo(Period::class, 'codperiod', 'codperiod');
    }

}
