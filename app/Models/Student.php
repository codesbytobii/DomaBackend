<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id', 'class_arm_id', 'reg_number', 'name', 'gender',
        'class_label', 'status', 'parent_name', 'parent_phone', 'parent_email', 'avatar_url',
    ];

    public function classArm(): BelongsTo { return $this->belongsTo(ClassArm::class); }
    public function results(): HasMany { return $this->hasMany(Result::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function attendances(): HasMany { return $this->hasMany(Attendance::class); }
}