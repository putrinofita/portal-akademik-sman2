<?php

namespace App\Http\Controllers;

use App\Enums\LetterRequestStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\LetterArchive;
use App\Models\LetterBatch;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Student);

        $scopedRequests = LetterRequest::query()
            ->when(
                $isStudent,
                fn ($query) => $query->whereHas('student', fn ($sq) => $sq->where('user_id', $user->id)),
            );

        $statusCounts = (clone $scopedRequests)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $countStatuses = fn (array $statuses): int => collect($statuses)
            ->sum(fn (LetterRequestStatus $s) => (int) ($statusCounts[$s->value] ?? 0));

        $completedCount = $countStatuses([LetterRequestStatus::Completed, LetterRequestStatus::ArchivedReadyPrint]);
        $internalActiveCount = $countStatuses([
            LetterRequestStatus::Draft,
            LetterRequestStatus::Submitted,
            LetterRequestStatus::TuValidated,
            LetterRequestStatus::WaitingHeadmasterAcc,
        ]);
        $externalCount = $countStatuses([
            LetterRequestStatus::WaitingSrikandiNumber,
            LetterRequestStatus::WaitingTte,
        ]);
        $issueCount = $countStatuses([
            LetterRequestStatus::RejectedIncomplete,
            LetterRequestStatus::ExcludedInactive,
        ]);

        $totalRequests = (int) $statusCounts->sum();

        $summary = [
            'students_total' => Student::query()->count(),
            'students_active' => Student::query()->where('status', StudentStatus::Active->value)->count(),
            'students_inactive' => Student::query()->where('status', StudentStatus::Inactive->value)->count(),
            'requests_total' => $totalRequests,
            'requests_external' => $externalCount,
            'requests_waiting_acc' => (int) ($statusCounts[LetterRequestStatus::WaitingHeadmasterAcc->value] ?? 0),
            'requests_sla_breached' => (clone $scopedRequests)->waitingHeadmasterSlaBreached()->count(),
            'requests_ready_print' => (int) ($statusCounts[LetterRequestStatus::ArchivedReadyPrint->value] ?? 0),
            'requests_completed' => (int) ($statusCounts[LetterRequestStatus::Completed->value] ?? 0),
            'batches_total' => LetterBatch::query()->count(),
            'archives_total' => LetterArchive::query()->count(),
        ];

        $recentRequests = (clone $scopedRequests)
            ->with(['student', 'batch'])
            ->latest('id')
            ->limit(6)
            ->get();

        // Donut chart breakdown by workflow group
        $pct = fn (int $val): int => $totalRequests > 0 ? (int) round(($val / $totalRequests) * 100) : 0;
        $statusBreakdown = [
            'total' => $totalRequests,
            'completion_rate' => $pct($completedCount),
            'items' => [
                ['label' => 'Arsip / Selesai', 'count' => $completedCount, 'pct' => $pct($completedCount), 'color' => '#34c759'],
                ['label' => 'Internal Sekolah', 'count' => $internalActiveCount, 'pct' => $pct($internalActiveCount), 'color' => '#1668e3'],
                ['label' => 'Eksternal SRIKANDI', 'count' => $externalCount, 'pct' => $pct($externalCount), 'color' => '#f59e0b'],
                ['label' => 'Perbaikan / Dikecualikan', 'count' => $issueCount, 'pct' => $pct($issueCount), 'color' => '#ef4444'],
            ],
        ];

        // Current month calendar marked days (event dates & batch deadlines)
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $eventDays = (clone $scopedRequests)
            ->whereBetween('event_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->pluck('event_date')
            ->map(fn ($d) => (int) $d->format('j'))
            ->unique()
            ->values()
            ->all();

        $deadlineDays = $isStudent
            ? []
            : LetterBatch::query()
                ->whereBetween('deadline_at', [$monthStart, $monthEnd])
                ->pluck('deadline_at')
                ->map(fn ($d) => (int) $d->format('j'))
                ->unique()
                ->values()
                ->all();

        $calendar = [
            'label' => now()->translatedFormat('F Y'),
            'today' => (int) now()->format('j'),
            'days_in_month' => (int) $monthStart->daysInMonth,
            'start_weekday' => (int) $monthStart->dayOfWeekIso, // 1 = Mon .. 7 = Sun
            'prev_month_days' => (int) $monthStart->copy()->subMonth()->daysInMonth,
            'event_days' => $eventDays,
            'deadline_days' => $deadlineDays,
        ];

        // Dynamic notice board (unread SLA reminders + live operational alerts)
        $notices = collect();
        foreach ($user->unreadNotifications()->latest()->limit(2)->get() as $notif) {
            $notices->push([
                'title' => 'Pengingat SLA Kepala Sekolah',
                'body' => $notif->data['message'] ?? 'Ada pengajuan melewati batas SLA.',
                'date' => $notif->created_at?->format('d M Y') ?? now()->format('d M Y'),
                'tone' => 'red',
                'url' => $user->hasRole(UserRole::Headmaster, UserRole::Admin) ? route('headmaster.dashboard') : route('letters.index'),
            ]);
        }

        if ($summary['requests_external'] > 0 && $notices->count() < 3) {
            $notices->push([
                'title' => 'Menunggu Proses SRIKANDI (Eksternal)',
                'body' => sprintf('%d pengajuan menunggu penomoran atau TTE manual di SRIKANDI.', $summary['requests_external']),
                'date' => now()->format('d M Y'),
                'tone' => 'amber',
                'url' => route('letters.index', ['scope' => 'external']),
            ]);
        }

        if ($summary['requests_ready_print'] > 0 && $notices->count() < 3) {
            $notices->push([
                'title' => 'Dokumen Siap Cetak & Serah Terima',
                'body' => sprintf('%d surat sudah terarsip otomatis dan siap dicetak sebagai hard file.', $summary['requests_ready_print']),
                'date' => now()->format('d M Y'),
                'tone' => 'blue',
                'url' => $isStudent ? route('student.dashboard') : route('archives.index', ['handover' => 'pending']),
            ]);
        }

        if ($notices->count() < 3) {
            $notices->push([
                'title' => 'Batas Kendali Semi-Otomatis SRIKANDI',
                'body' => 'Tidak ada integrasi API otomatis ke SRIKANDI; penomoran & TTE dilakukan manual lalu diinput balik oleh TU.',
                'date' => now()->format('d M Y'),
                'tone' => 'blue',
                'url' => route('letters.index'),
            ]);
        }

        return view('dashboard.index', compact(
            'user',
            'summary',
            'recentRequests',
            'statusBreakdown',
            'calendar',
            'notices',
        ));
    }

    public function adminUsers(): View
    {
        $users = User::query()
            ->with('student')
            ->orderBy('role')
            ->orderBy('email')
            ->get();

        return view('dashboard.admin-users', compact('users'));
    }

    public function student(Request $request): View
    {
        $user = $request->user();
        $student = $user->student;
        $requests = $student !== null
            ? $student->letterRequests()->with(['batch', 'archive'])->latest('id')->get()
            : collect();

        return view('dashboard.student', compact('user', 'student', 'requests'));
    }

    public function tu(): View
    {
        $requests = LetterRequest::query()
            ->with(['student', 'batch', 'archive'])
            ->latest('id')
            ->get();

        $batches = LetterBatch::query()
            ->withCount('requests')
            ->latest('id')
            ->get();

        return view('dashboard.tu', compact('requests', 'batches'));
    }

    public function operator(): View
    {
        $students = Student::query()
            ->with('user')
            ->orderBy('rombel')
            ->orderBy('full_name')
            ->get();

        return view('dashboard.operator', compact('students'));
    }

    public function headmaster(): View
    {
        $slaHours = (int) config('portal.headmaster_sla_hours', 48);

        $waitingApproval = LetterRequest::query()
            ->with(['student', 'batch'])
            ->where('status', LetterRequestStatus::WaitingHeadmasterAcc->value)
            ->orderBy('srikandi_requested_at')
            ->get();

        $slaBreachedCount = $waitingApproval->filter(fn (LetterRequest $r) => $r->isHeadmasterSlaBreached($slaHours))->count();

        return view('dashboard.headmaster', compact('waitingApproval', 'slaHours', 'slaBreachedCount'));
    }

    public function curriculum(): View
    {
        $summary = [
            'graduated' => Student::query()->where('status', StudentStatus::Graduated->value)->count(),
            'active' => Student::query()->where('status', StudentStatus::Active->value)->count(),
            'inactive' => Student::query()->where('status', StudentStatus::Inactive->value)->count(),
            'archive_numbers' => LetterArchive::query()->count(),
        ];

        return view('dashboard.curriculum', compact('summary'));
    }
}
