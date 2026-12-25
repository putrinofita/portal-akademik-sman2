<?php

namespace App\Policies;

use App\Enums\LetterRequestStatus;
use App\Enums\UserRole;
use App\Models\LetterRequest;
use App\Models\User;

class LetterRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::Tu,
            UserRole::Operator,
            UserRole::Headmaster,
            UserRole::Curriculum,
            UserRole::Admin,
        );
    }

    public function view(User $user, LetterRequest $letterRequest): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        if (! $user->hasRole(UserRole::Student)) {
            return false;
        }

        return $letterRequest->student?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Student, UserRole::Tu, UserRole::Admin);
    }

    public function resubmit(User $user, LetterRequest $letterRequest): bool
    {
        if (! in_array($letterRequest->status, [LetterRequestStatus::Draft, LetterRequestStatus::RejectedIncomplete], true)) {
            return false;
        }

        if ($user->hasRole(UserRole::Tu, UserRole::Admin)) {
            return true;
        }

        return $user->hasRole(UserRole::Student)
            && $letterRequest->student?->user_id === $user->id;
    }

    public function validateByTu(User $user): bool
    {
        return $user->hasRole(UserRole::Tu, UserRole::Admin);
    }

    public function approveByHeadmaster(User $user): bool
    {
        return $user->hasRole(UserRole::Headmaster, UserRole::Admin);
    }
}
