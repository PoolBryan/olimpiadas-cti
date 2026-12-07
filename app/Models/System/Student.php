<?php

namespace App\Models\System;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Person;

class Student extends Model
{
    use SoftDeletes;

    protected $table      = 'system.student';
    protected $primaryKey = 'codstudent';

    protected $fillable = [
        'codperson',
        'codschool',
        'carnet',
        'carnet_server'
    ];

    protected $appends = ['carnet_url'];

    // Persona
    public function person()
    {
        return $this->belongsTo(Person::class, 'codperson', 'codperson');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'codschool', 'codschool');
    }

    public function results()
    {
        return $this->hasMany(Result::class, 'codstudent', 'codstudent');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'codstudent', 'codstudent');
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($student) {

            if ($student->isForceDeleting()) {

                // elimina definitivamente
                $student->results()->forceDelete();
            } else {

                // soft delete
                $student->results()->delete();
            }
        });
    }

    public function getCarnetUrlAttribute()
    {
        if (!$this->carnet) {
            return asset('img/carnet.jpg');
        }

        return files_url($this->carnet, $this->carnet_server);
    }
}
