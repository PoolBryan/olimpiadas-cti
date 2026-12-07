<?php

namespace App\Models\System;

use App\Models\Career;
use App\Models\Cycle;
use App\Models\Person;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UniversityResult extends Model
{
    use SoftDeletes;

    protected $table      = 'system.university_results';
    protected $primaryKey = 'coduniversity_result';

    protected $fillable = [
        'codolympic',
        'codperson',
        'codcareer',
        'codcycle',
        'score',
        'position',
        'type_scholarship',
        'participated_school_olympic',
    ];

    protected $casts = [
        'participated_school_olympic' => 'boolean',
    ];

    public function olympic()
    {
        return $this->belongsTo(Olympic::class, 'codolympic', 'codolympic');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'codperson', 'codperson');
    }

    public function career()
    {
        return $this->belongsTo(Career::class, 'codcareer', 'codcareer');
    }

    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'codcycle', 'codcycle');
    }
}
