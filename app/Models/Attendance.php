<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'student_id', 'class_arm_id', 'date', 'status', 'marked_by'];
    protected function casts(): array { return ['date' => 'date']; }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
