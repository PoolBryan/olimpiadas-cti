<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OlympicSchool extends Model
{
    use SoftDeletes;

    protected $table = 'system.olympic_school';
    protected $primaryKey = 'codolympic_school';

    protected $fillable = [
        'codolympic',
        'codschool',
    ];

    protected $casts = [
        'codolympic' => 'integer',
        'codschool'  => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function olympic()
    {
        return $this->belongsTo(Olympic::class, 'codolympic', 'codolympic');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'codschool', 'codschool');
    }

    public function results()
    {
        return $this->hasMany(Result::class, 'codolympic_school', 'codolympic_school');
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES AVANZADAS
    |--------------------------------------------------------------------------
    */

    // Todos los estudiantes que participaron (a través de resultados)
    public function students()
    {
        return $this->hasManyThrough(
            Student::class,
            Result::class,
            'codolympic_school', // FK en results
            'codstudent',        // FK en student
            'codolympic_school', // PK local
            'codstudent'         // PK en student
        );
    }
}