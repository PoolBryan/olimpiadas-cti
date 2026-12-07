<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class CourseModule extends Model
{
    protected $table      = 'system.course_modules';
    protected $primaryKey = 'codcourse_module';

    protected $fillable = ['codcourse', 'name', 'order', 'status'];

    public function course()
    {
        return $this->belongsTo(Course::class, 'codcourse', 'codcourse');
    }

    public function notes()
    {
        return $this->hasMany(StudentNote::class, 'codcourse_module', 'codcourse_module');
    }
}
