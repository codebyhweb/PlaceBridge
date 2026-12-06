<?php

namespace app\models;

class Clearance extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public int $department_id = 0;
    public ?int $program_id = null;
    public ?string $session = null;
    public string $status = 'submitted';
    public ?string $submitted_at = null;
    public ?string $approved_at = null;
    public ?int $approved_by = null;
    public ?string $remarks = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public static function tableName(): string
    {
        return 'clearances';
    }

    public function attributes(): array
    {
        return [
            'user_id', 'department_id', 'program_id', 'session', 'status',
            'submitted_at', 'approved_at', 'approved_by', 'remarks', 'updated_at',
        ];
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    public function department(): ?Department
    {
        return Department::find($this->department_id);
    }

    public function program(): ?Program
    {
        return $this->program_id ? Program::find($this->program_id) : null;
    }

    public function approver(): ?Admin
    {
        return $this->approved_by ? Admin::find($this->approved_by) : null;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_SUBMITTED => 'Submitted',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
    }
}
