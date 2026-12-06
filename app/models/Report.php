<?php

namespace app\models;

class Report extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public ?int $placement_id = null;
    public ?string $title = null;
    public ?string $file_path = null;
    public ?string $submitted_at = null;
    public string $status = 'draft';
    public ?int $reviewed_by = null;
    public ?string $review_note = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_REVIEWED = 'reviewed';
    public const STATUS_ACCEPTED = 'accepted';

    public static function tableName(): string
    {
        return 'reports';
    }

    public function attributes(): array
    {
        return ['user_id', 'placement_id', 'title', 'file_path', 'submitted_at', 'status', 'reviewed_by', 'review_note', 'updated_at'];
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_SUBMITTED => 'Submitted',
            self::STATUS_REVIEWED => 'Reviewed',
            self::STATUS_ACCEPTED => 'Accepted',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
    }
}
