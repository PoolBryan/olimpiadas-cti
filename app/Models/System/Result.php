<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Result extends Model
{
    use SoftDeletes;

    protected $table = 'system.results';
    protected $primaryKey = 'codresult';

    protected $fillable = [
        'codolympic_school',
        'codstudent',
        'codgrade',
        'codsection',
        'score',
        'position',
        'type_scholarship',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function olympic_school()
    {
        return $this->belongsTo(OlympicSchool::class, 'codolympic_school', 'codolympic_school');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'codstudent', 'codstudent');
    }

    public function grade()
    {
        return $this->belongsTo(\App\Models\Grade::class, 'codgrade', 'codgrade');
    }

    public function section()
    {
        return $this->belongsTo(\App\Models\Section::class, 'codsection', 'codsection');
    }
}
