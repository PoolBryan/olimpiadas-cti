<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use App\Models\Security\User;
use App\Models\System\Student;

class Person extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table        = "main.person";
    protected $primaryKey   = "codperson";
    protected $fillable     =
    [
        'codtd_identify',
        'codubigeo',
        'codgender',
        'codcivil_status',
        'identify_number',
        'firstname',
        'lastname_father',
        'lastname_mom',
        'email',
        'birthday',
        'phone',
        'address',
        'department',
        'province',
        'district',
        'nationality',
        'photo',
        'photo_server',
    ];
    protected $hidden       = ['created_at', 'updated_at'];
    protected $appends = ['photo_url'];

    public function users()
    {
        return $this->hasMany(User::class, 'codperson', 'codperson');
    }


    public function getPhotoUrlAttribute()
    {
        if (!$this->photo) {
            return match ((int) $this->codgender) {
                1       => asset('img/man.webp'),
                2       => asset('img/women.webp'),
                default => asset('img/person.webp')
            };
        }

        return files_url($this->photo, $this->photo_server);
    }
    

    public function students()
    {
        return $this->hasMany(
            Student::class,
            'codperson',   // FK en student
            'codperson'    // PK en person
        );
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($person) {

            if ($person->isForceDeleting()) {

                // elimina definitivamente
                $person->students()->forceDelete();
            } else {

                // soft delete
                $person->students()->delete();
            }
        });
    }
}
