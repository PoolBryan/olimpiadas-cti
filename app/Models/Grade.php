<?php
// app/Models/Grade.php

namespace App\Models;

use App\Models\System\Student;
use App\Models\System\GradeSchedule;
use App\Models\System\Schedules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Grade extends Model
{
    use SoftDeletes;

    protected $table      = 'main.grade';
    protected $primaryKey = 'codgrade';

    protected $fillable = [
        'codlevel',
        'name_large',
        'name_short',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    public function level()
    {
        return $this->belongsTo(Level::class, 'codlevel', 'codlevel');
    }

    public function results()
    {
        return $this->hasMany(\App\Models\System\Result::class, 'codgrade', 'codgrade');
    }
}
