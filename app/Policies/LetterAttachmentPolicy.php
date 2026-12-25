<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LetterAttachment;
use App\Models\User;

class LetterAttachmentPolicy
{
    public function download(User $user, LetterAttachment $attachment): bool
    {
        if ($user->hasRole(UserRole::Tu, UserRole::Operator, UserRole::Headmaster, UserRole::Admin)) {
            return true;
        }

        if (! $user->hasRole(UserRole::Student)) {
            return false;
        }

        $attachment->loadMissing('letterRequest.student');

        return $attachment->letterRequest?->student?->user_id === $user->id;
    }

    public function verify(User $user): bool
    {
        return $user->hasRole(UserRole::Tu, UserRole::Admin);
    }
}
