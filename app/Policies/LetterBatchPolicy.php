<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LetterBatch;
use App\Models\User;

class LetterBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Tu, UserRole::Operator, UserRole::Headmaster, UserRole::Admin);
    }

    public function view(User $user, LetterBatch $batch): bool
    {
        return $this->viewAny($user);
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(UserRole::Tu, UserRole::Admin);
    }
}
