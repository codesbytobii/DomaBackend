<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassArm extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'class_name', 'arm', 'label', 'level', 'capacity', 'form_teacher_id', 'next_class_label'];

    public function formTeacher(): BelongsTo { return $this->belongsTo(User::class, 'form_teacher_id'); }
    public function students(): HasMany { return $this->hasMany(Student::class); }

    // Add this method inside the ClassArm class
    public function subjects()
    {
        return $this->belongsToMany(
            Subject::class,
            'class_subjects',
            'class_arm_id',
            'subject_id'
        )->withTimestamps();
    }
}
