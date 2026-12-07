<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    public function view(User $user, Quiz $quiz): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return (int) $quiz->course?->teacher_id === (int) $user->id;
        }

        if ($user->isStudent()) {
            return $quiz->status === 'published'
                && $user->enrollments()
                    ->where('class_id', $quiz->course?->class_id)
                    ->where('status', 'active')
                    ->exists();
        }

        return false;
    }

    public function manage(User $user, Quiz $quiz): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && (int) $quiz->course?->teacher_id === (int) $user->id);
    }
}

