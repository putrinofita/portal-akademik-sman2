<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Enums\StudentStatus;
use App\Http\Requests\Students\SearchStudentsRequest;
use App\Models\Student;
use App\Services\StudentLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentLookupService $lookup,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Student::class);

        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $students = $this->lookup->paginate($search, $status, perPage: 15);
        $counts = [
            'all' => Student::query()->count(),
            'active' => Student::query()->where('status', StudentStatus::Active->value)->count(),
            'inactive' => Student::query()->where('status', StudentStatus::Inactive->value)->count(),
            'graduated' => Student::query()->where('status', StudentStatus::Graduated->value)->count(),
        ];

        return view('students.index', compact('students', 'counts', 'search', 'status'));
    }

    public function lookup(Request $request): View
    {
        Gate::authorize('searchForAutofill', Student::class);

        $initialStudents = $this->lookup->search(limit: 10);
        $serviceTypes = ServiceType::cases();

        return view('students.lookup', compact('initialStudents', 'serviceTypes'));
    }

    public function search(SearchStudentsRequest $request): JsonResponse
    {
        Gate::authorize('searchForAutofill', Student::class);

        $serviceType = $request->validated('service_type');
        $students = $this->lookup->search(
            query: $request->validated('q'),
            status: $request->validated('status'),
            limit: (int) ($request->validated('limit') ?? 20),
        );

        return response()->json([
            'data' => $students
                ->map(fn (Student $student) => $this->lookup->formatForAutofill($student, $serviceType))
                ->values(),
        ]);
    }

    public function autofill(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('view', $student);
        Gate::authorize('searchForAutofill', Student::class);

        $serviceType = $request->string('service_type')->trim()->toString() ?: null;

        return response()->json([
            'data' => $this->lookup->formatForAutofill($student, $serviceType),
        ]);
    }
}
