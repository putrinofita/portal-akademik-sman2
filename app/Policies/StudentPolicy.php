<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::Operator,
            UserRole::Tu,
            UserRole::Headmaster,
            UserRole::Curriculum,
            UserRole::Admin,
        );
    }

    public function view(User $user, Student $student): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        return $user->hasRole(UserRole::Student) && $student->user_id === $user->id;
    }

    public function searchForAutofill(User $user): bool
    {
        return $user->hasRole(UserRole::Operator, UserRole::Tu, UserRole::Admin);
    }

    public function import(User $user): bool
    {
        return $user->hasRole(UserRole::Operator, UserRole::Admin);
    }
}
