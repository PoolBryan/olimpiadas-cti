<?php

namespace App\Models;

use App\Models\System\Result;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Section extends Model
{
    use SoftDeletes;

    protected $table = 'main.section';
    protected $primaryKey = 'codsection';

    protected $fillable = [
        'name_large',
        'name_short',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function results()
    {
        return $this->hasMany(Result::class, 'codsection', 'codsection');
    }
}