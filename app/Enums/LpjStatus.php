<?php

namespace App\Enums;

enum LpjStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderVerification = 'under_verification';
    case RevisionRequired = 'revision_required';
    case Verified = 'verified';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Diajukan',
            self::UnderVerification => 'Sedang diverifikasi',
            self::RevisionRequired => 'Perlu revisi',
            self::Verified => 'Terverifikasi',
            self::PendingApproval => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Archived => 'Diarsipkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Submitted => 'info',
            self::UnderVerification => 'cyan',
            self::RevisionRequired => 'warning',
            self::Verified => 'teal',
            self::PendingApproval => 'indigo',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Archived => 'slate',
        };
    }

    public function canEdit(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequired], true);
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draft => $target === self::Submitted,
            self::RevisionRequired => $target === self::Submitted,
            self::Submitted => $target === self::UnderVerification,
            self::UnderVerification => in_array($target, [self::RevisionRequired, self::Verified], true),
            self::Verified => $target === self::PendingApproval,
            self::PendingApproval => in_array($target, [self::RevisionRequired, self::Approved, self::Rejected], true),
            self::Approved => $target === self::Archived,
            default => false,
        };
    }
}
