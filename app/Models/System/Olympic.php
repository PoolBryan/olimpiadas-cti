<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Olympic extends Model
{
    use SoftDeletes;

    protected $table = 'system.olympics';
    protected $primaryKey = 'codolympic';

    protected $fillable = [
        'codperiod',
        'name',
        'type',
        'created_at'
    ];

    public const TYPE_SCHOOL     = 'escolar';
    public const TYPE_UNIVERSITY = 'universitaria';

    protected $casts = [
        'codperiod' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function period()
    {
        return $this->belongsTo(Period::class, 'codperiod', 'codperiod');
    }

    public function olympicSchools()
    {
        return $this->hasMany(OlympicSchool::class, 'codolympic', 'codolympic');
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES AVANZADAS
    |--------------------------------------------------------------------------
    */

    // Todos los colegios participantes
    public function schools()
    {
        return $this->hasManyThrough(
            School::class,
            OlympicSchool::class,
            'codolympic', // FK en olympic_school
            'codschool',  // FK en schools
            'codolympic', // PK local
            'codschool'   // PK en schools
        );
    }

    // Todos los resultados de la olimpiada
    public function results()
    {
        return $this->hasManyThrough(
            Result::class,
            OlympicSchool::class,
            'codolympic',         // FK en olympic_school
            'codolympic_school',  // FK en results
            'codolympic',         // PK local
            'codolympic_school'   // PK intermedia
        );
    }

    // Resultados universitarios (solo aplica si type = universitaria)
    public function universityResults()
    {
        return $this->hasMany(UniversityResult::class, 'codolympic', 'codolympic');
    }

    public function isUniversity(): bool
    {
        return $this->type === self::TYPE_UNIVERSITY;
    }

    public function isSchool(): bool
    {
        return $this->type !== self::TYPE_UNIVERSITY;
    }
}