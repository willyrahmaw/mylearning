<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function view(User $user, Course $course): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return (int) $course->teacher_id === (int) $user->id;
        }

        if ($user->isStudent()) {
            if ($course->status !== 'published') {
                return false;
            }

            return $user->enrollments()
                ->where('class_id', $course->class_id)
                ->where('status', 'active')
                ->exists();
        }

        return false;
    }

    public function manage(User $user, Course $course): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && (int) $course->teacher_id === (int) $user->id);
    }
}

