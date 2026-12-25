<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class HeadmasterSlaReminderNotification extends Notification
{
    use Queueable;

    /**
     * @param  list<string>  $trackingCodes
     */
    public function __construct(
        public readonly int $overdueCount,
        public readonly int $slaHours,
        public readonly array $trackingCodes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $codes = $this->trackingCodes;
        sort($codes);

        return [
            'kind' => 'headmaster_sla_reminder',
            'overdue_count' => $this->overdueCount,
            'sla_hours' => $this->slaHours,
            'tracking_codes' => $codes,
            'message' => sprintf(
                'Terdapat %d pengajuan menunggu ACC Kepala Sekolah melewati batas SLA > %d jam (%s).',
                $this->overdueCount,
                $this->slaHours,
                implode(', ', array_slice($codes, 0, 5)),
            ),
        ];
    }
}
