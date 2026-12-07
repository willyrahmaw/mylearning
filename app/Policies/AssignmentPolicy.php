<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return (int) $assignment->course?->teacher_id === (int) $user->id;
        }

        if ($user->isStudent()) {
            return $assignment->status === 'published'
                && $user->enrollments()
                    ->where('class_id', $assignment->course?->class_id)
                    ->where('status', 'active')
                    ->exists();
        }

        return false;
    }

    public function manage(User $user, Assignment $assignment): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && (int) $assignment->course?->teacher_id === (int) $user->id);
    }
}

