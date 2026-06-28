<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class StudentSkill extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id', 'student_id', 'term_id', 'filled_by',
        'punctuality', 'neatness', 'politeness', 'honesty', 'reliability',
        'leadership', 'cooperation', 'self_control', 'responsibility',
        'initiative', 'perseverance', 'attentiveness',
        'handwriting', 'verbal_fluency', 'sports',
        'artistic_creativity', 'handling_tools', 'drawing_painting',
    ];
}