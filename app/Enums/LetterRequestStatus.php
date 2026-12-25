<?php

namespace App\Enums;

enum LetterRequestStatus: string
{
    case Draft = 'draft';
    case RejectedIncomplete = 'rejected_incomplete';
    case Submitted = 'submitted';
    case TuValidated = 'tu_validated';
    case WaitingSrikandiNumber = 'waiting_srikandi_number';
    case WaitingHeadmasterAcc = 'waiting_headmaster_acc';
    case WaitingTte = 'waiting_tte';
    case ArchivedReadyPrint = 'archived_ready_print';
    case Completed = 'completed';
    case ExcludedInactive = 'excluded_inactive';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::RejectedIncomplete => 'Ditolak (Berkas Kurang)',
            self::Submitted => 'Diajukan',
            self::TuValidated => 'Tervalidasi TU',
            self::WaitingSrikandiNumber => 'Menunggu Nomor SRIKANDI',
            self::WaitingHeadmasterAcc => 'Menunggu ACC Kepala Sekolah',
            self::WaitingTte => 'Menunggu TTE SRIKANDI',
            self::ArchivedReadyPrint => 'Diarsipkan & Siap Cetak',
            self::Completed => 'Selesai / Diserahkan',
            self::ExcludedInactive => 'Dikecualikan (Siswa Tidak Aktif)',
        };
    }

    public function scope(): string
    {
        return match ($this) {
            self::WaitingSrikandiNumber, self::WaitingTte => 'external',
            self::ExcludedInactive => 'exception',
            default => 'internal',
        };
    }

    public function scopeLabel(): string
    {
        return match ($this->scope()) {
            'external' => 'Eksternal (SRIKANDI)',
            'exception' => 'Pengecualian',
            default => 'Internal Sekolah',
        };
    }

    public function isExternalSrikandi(): bool
    {
        return $this->scope() === 'external';
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::ExcludedInactive], true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted, self::RejectedIncomplete, self::ExcludedInactive],
            self::RejectedIncomplete => [self::Submitted, self::RejectedIncomplete, self::Draft, self::ExcludedInactive],
            self::Submitted => [self::TuValidated, self::RejectedIncomplete, self::ExcludedInactive],
            self::TuValidated => [self::WaitingSrikandiNumber, self::ExcludedInactive],
            self::WaitingSrikandiNumber => [self::WaitingHeadmasterAcc],
            self::WaitingHeadmasterAcc => [self::WaitingTte, self::RejectedIncomplete],
            self::WaitingTte => [self::ArchivedReadyPrint],
            self::ArchivedReadyPrint => [self::Completed],
            self::Completed, self::ExcludedInactive => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'badge-slate',
            self::RejectedIncomplete, self::ExcludedInactive => 'badge-red',
            self::Submitted, self::TuValidated => 'badge-blue',
            self::WaitingSrikandiNumber, self::WaitingTte => 'badge-amber',
            self::WaitingHeadmasterAcc => 'badge-purple',
            self::ArchivedReadyPrint => 'badge-teal',
            self::Completed => 'badge-green',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
