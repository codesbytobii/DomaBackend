<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class StudentRemark extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id', 'student_id', 'term_id',
        'teacher_remark', 'principal_remark', 'next_term_begins',
    ];

    protected function casts(): array
    {
        return ['next_term_begins' => 'date'];
    }
}