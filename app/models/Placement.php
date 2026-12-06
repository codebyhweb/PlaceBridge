<?php

namespace app\models;

class Placement extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public string $company_name = '';
    public ?string $company_address = null;
    public ?string $company_contact_name = null;
    public ?string $company_contact_phone = null;
    public ?string $company_contact_email = null;
    public ?string $supervisor_name = null;
    public ?string $supervisor_email = null;
    public ?string $supervisor_phone = null;
    public ?string $start_date = null;
    public ?string $end_date = null;
    public string $status = 'pending';
    public ?int $approved_by = null;
    public ?string $approved_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    public static function tableName(): string
    {
        return 'placements';
    }

    public function attributes(): array
    {
        return [
            'user_id', 'company_name', 'company_address', 'company_contact_name',
            'company_contact_phone', 'company_contact_email', 'supervisor_name',
            'supervisor_email', 'supervisor_phone', 'start_date', 'end_date',
            'status', 'approved_by', 'approved_at', 'updated_at',
        ];
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pending approval',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_ACTIVE => 'In training',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_REJECTED => 'Rejected',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
    }

    public function durationWeeks(): int
    {
        if (!$this->start_date || !$this->end_date) {
            return 0;
        }
        $start = strtotime($this->start_date);
        $end = strtotime($this->end_date);
        if ($start === false || $end === false || $end <= $start) {
            return 0;
        }
        return (int) ceil(($end - $start) / (86400 * 7));
    }
}
