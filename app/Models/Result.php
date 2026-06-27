<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id', 'student_id', 'subject_id', 'class_arm_id', 'term_id',
        'teacher_id', 'ca1', 'ca2', 'exam', 'total', 'grade', 'position', 'status', 'approved_at',
    ];
    protected function casts(): array { return ['approved_at' => 'datetime']; }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
}
