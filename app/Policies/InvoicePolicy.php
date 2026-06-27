<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if (in_array($user->role, ['super_admin', 'school_admin'])) {
            return true;
        }
        // Parent may view an invoice only for one of their children.
        return Guardian::where('user_id', $user->id)->where('student_id', $invoice->student_id)->exists();
    }

    public function manage(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'school_admin']);
    }
}
