<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssistanceSession extends Model
{
    use SoftDeletes;
    const MODE_ENTRY = 'entry';
    const MODE_EXIT = 'exit';
    const MODE_CLOSED = 'closed';

    protected $table = 'system.assistance_session';
    protected $primaryKey = 'codassistance_session';

    protected $fillable = [
        'codcourse',
        'date',
        'time_opening',
        'time_ending',

        // NUEVO
        'mode',
    ];
    public function course()
    {
        return $this->belongsTo(Course::class, 'codcourse', 'codcourse');
    }
}
