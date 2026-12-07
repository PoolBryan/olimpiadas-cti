<?php
// app/Models/System/GradeSchedule.php

namespace App\Models\System;

use App\Models\Grade;
use App\Models\Level;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;

    protected $table      = 'system.courses';
    protected $primaryKey = 'codcourse';

    protected $fillable = [
        'codlevel',
        'name',
        'slug',
        'description',
        'wallpaper',
        'code',
        'status',
    ];

    public function level()
    {
        return $this->belongsTo(Level::class, 'codlevel', 'codlevel');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'codcourse', 'codcourse');
    }

    public function courseModules()
    {
        return $this->hasMany(CourseModule::class, 'codcourse', 'codcourse')->orderBy('order');
    }
}
