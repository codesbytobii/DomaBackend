<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeachingAssignment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'teacher_id', 'subject_id', 'class_arm_id'];

    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function classArm(): BelongsTo { return $this->belongsTo(ClassArm::class); }
}
