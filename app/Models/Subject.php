<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'name', 'code'];

    // Add this method inside the Subject class
    public function classArms()
    {
        return $this->belongsToMany(
            ClassArm::class,
            'class_subjects',
            'subject_id',
            'class_arm_id'
        )->withTimestamps();
    }
    }
