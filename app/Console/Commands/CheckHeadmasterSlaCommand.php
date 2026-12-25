<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\LetterRequest;
use App\Models\User;
use App\Notifications\HeadmasterSlaReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CheckHeadmasterSlaCommand extends Command
{
    protected $signature = 'portal:check-headmaster-sla
        {--hours= : Batas jam SLA (default dari config portal.headmaster_sla_hours)}
        {--force : Kirim pengingat meski notifikasi identik belum dibaca}';

    protected $description = 'Deteksi pengajuan waiting_headmaster_acc yang melewati batas SLA (> 48 jam) dan kirim pengingat database.';

    public function handle(): int
    {
        $slaHours = $this->option('hours') !== null
            ? max(1, (int) $this->option('hours'))
            : (int) config('portal.headmaster_sla_hours', 48);

        $overdue = LetterRequest::query()
            ->waitingHeadmasterSlaBreached($slaHours)
            ->with('student')
            ->orderBy('srikandi_requested_at')
            ->get();

        if ($overdue->isEmpty()) {
            $this->info("Tidak ada pengajuan waiting_headmaster_acc yang melewati SLA > {$slaHours} jam.");

            return self::SUCCESS;
        }

        $trackingCodes = $overdue->pluck('tracking_code')->sort()->values()->all();
        $recipients = User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Headmaster->value, UserRole::Tu->value])
            ->get();

        $force = (bool) $this->option('force');
        $sentCount = 0;

        foreach ($recipients as $user) {
            if (! $force) {
                $hasDuplicateUnread = $user->unreadNotifications()
                    ->where('type', HeadmasterSlaReminderNotification::class)
                    ->where('created_at', '>=', now()->subHours(12))
                    ->get()
                    ->contains(function ($notification) use ($trackingCodes, $slaHours): bool {
                        $data = (array) $notification->data;

                        return ($data['tracking_codes'] ?? []) === $trackingCodes
                            && (int) ($data['sla_hours'] ?? 0) === $slaHours;
                    });

                if ($hasDuplicateUnread) {
                    continue;
                }
            }

            Notification::send($user, new HeadmasterSlaReminderNotification(
                overdueCount: $overdue->count(),
                slaHours: $slaHours,
                trackingCodes: $trackingCodes,
            ));
            $sentCount++;
        }

        Log::warning('Pengingat SLA ACC Kepala Sekolah dipicu.', [
            'sla_hours' => $slaHours,
            'overdue_count' => $overdue->count(),
            'tracking_codes' => $trackingCodes,
            'notified_users' => $sentCount,
        ]);

        $this->warn(sprintf(
            'Terdeteksi %d pengajuan melewati SLA > %d jam (%s). Notifikasi dikirim ke %d pengguna.',
            $overdue->count(),
            $slaHours,
            implode(', ', $trackingCodes),
            $sentCount,
        ));

        return self::SUCCESS;
    }
}
