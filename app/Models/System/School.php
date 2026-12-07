<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use SoftDeletes;

    protected $table = 'system.schools';
    protected $primaryKey = 'codschool';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'logo',
        'logo_server',
        'web_api',
        'director',
        'sudirector',
        'show_result'
    ];
    protected $appends = ['logo_url'];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function getLogoUrlAttribute()
    {
        if (!$this->logo) {
            return asset('img/logo_default.webp');
        }

        return files_url($this->logo, $this->logo_server);
    }

    public function olympicSchools()
    {
        return $this->hasMany(OlympicSchool::class, 'codschool', 'codschool');
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'codschool', 'codschool');
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES AVANZADAS
    |--------------------------------------------------------------------------
    */

    // Todas las olimpiadas donde participa
    public function olympics()
    {
        return $this->hasManyThrough(
            Olympic::class,
            OlympicSchool::class,
            'codschool',   // FK en olympic_school
            'codolympic',  // FK en olympics
            'codschool',   // PK local
            'codolympic'   // PK en olympics
        );
    }

    // Todos los resultados del colegio
    public function results()
    {
        return $this->hasManyThrough(
            Result::class,
            OlympicSchool::class,
            'codschool',           // FK en olympic_school
            'codolympic_school',   // FK en results
            'codschool',           // PK local
            'codolympic_school'    // PK intermedia
        );
    }
}
