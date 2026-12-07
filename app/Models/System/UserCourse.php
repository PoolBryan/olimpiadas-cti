<?php

namespace App\Models\System;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Person;
use App\Models\Security\User;

class UserCourse extends Model
{
    use SoftDeletes;

    protected $table      = 'system.user_course';
    protected $primaryKey = 'coduser_course';

    protected $fillable = [
        'codcourse',
        'coduser',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'codcourse', 'codcourse');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'coduser', 'coduser');
    }
}
