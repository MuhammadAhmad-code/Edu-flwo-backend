<?php

namespace App\Modules\TeacherApplications\Policies;

use App\Models\User;
use App\Modules\TeacherApplications\Models\TeacherApplication;

class TeacherApplicationPolicy
{
    public function view(User $user, TeacherApplication $application): bool
    {
        return $user->id === $application->user_id || $user->hasRole('admin');
    }

    public function viewOwnCv(User $user, TeacherApplication $application): bool
    {
        return $user->id === $application->user_id;
    }

    public function viewAdminCv(User $user, TeacherApplication $application): bool
    {
        return $user->hasRole('admin');
    }

    public function review(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
