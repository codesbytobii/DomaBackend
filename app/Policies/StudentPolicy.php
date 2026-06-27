<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;

/**
 * Auto-discovered by Laravel for the Student model. Tenant isolation is already
 * guaranteed by the global scope; these checks add ROLE and OWNERSHIP rules on
 * top (a parent may only see their own children).
 */
class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'school_admin', 'teacher']);
    }

    public function view(User $user, Student $student): bool
    {
        if (in_array($user->role, ['super_admin', 'school_admin', 'teacher'])) {
            return true; // same-school already enforced by TenantScope
        }
        // Parent: must be a guardian of this student.
        return Guardian::where('user_id', $user->id)->where('student_id', $student->id)->exists();
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'school_admin']);
    }

    public function update(User $user, Student $student): bool
    {
        return in_array($user->role, ['super_admin', 'school_admin']);
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->isSchoolAdmin() || $user->isSuperAdmin();
    }
}
