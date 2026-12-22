<?php

namespace App\Modules\Courses\Policies;

use App\Models\User;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;

class CoursePolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('teacher')
            && $user->teacherProfile?->status === 'approved';
    }

    public function manage(User $user, Course $course): bool
    {
        return ($user->hasRole('teacher') && $course->teacher_id === $user->id)
            || $user->hasRole('admin');
    }

    public function moderate(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function accessContent(User $user, Course $course): bool
    {
        if ($course->teacher_id === $user->id || $user->hasRole('admin')) {
            return true;
        }

        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'active')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}
