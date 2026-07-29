<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * roles: super_admin | school_admin | teacher | parent (accountant later)
 * super_admin has school_id = null.
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'school_id',
        'phone', 'subject', 'form_class', 'avatar_url',
        'password_changed',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'password_changed' => 'boolean'];
    }

    public function school(): BelongsTo { return $this->belongsTo(School::class); }

    public function teachingAssignments(): HasMany { return $this->hasMany(TeachingAssignment::class, 'teacher_id'); }

    /** Children this user is a guardian of (parent portal). */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'guardians')->withPivot('relationship');
    }

    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isSchoolAdmin(): bool { return $this->role === 'school_admin'; }
    public function isTeacher(): bool { return $this->role === 'teacher'; }
    public function isParent(): bool { return $this->role === 'parent'; }

    /** True if this teacher is assigned to teach $subjectId in $classArmId. */
    public function teaches(int $subjectId, int $classArmId): bool
    {
        return $this->teachingAssignments()
            ->where('subject_id', $subjectId)
            ->where('class_arm_id', $classArmId)
            ->exists();
    }

    public static function generateTempPassword(): string
    {
        $words = ['Doma', 'School', 'Learn', 'Grade', 'Class', 'Term'];
        $word  = $words[array_rand($words)];
        $nums  = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        return $word . $nums;
    }
}
