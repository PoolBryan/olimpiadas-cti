<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class StudentNote extends Model
{
    protected $table      = 'system.student_notes';
    protected $primaryKey = 'codnote';

    protected $fillable = ['codcourse_module', 'codenrollment', 'score'];

    public function module()
    {
        return $this->belongsTo(CourseModule::class, 'codcourse_module', 'codcourse_module');
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'codenrollment', 'codenrollment');
    }
}
