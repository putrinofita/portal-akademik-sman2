<?php

namespace App\Providers;

use App\Models\LetterAttachment;
use App\Models\LetterBatch;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Policies\LetterAttachmentPolicy;
use App\Policies\LetterBatchPolicy;
use App\Policies\LetterRequestPolicy;
use App\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(LetterRequest::class, LetterRequestPolicy::class);
        Gate::policy(LetterAttachment::class, LetterAttachmentPolicy::class);
        Gate::policy(LetterBatch::class, LetterBatchPolicy::class);
    }
}
