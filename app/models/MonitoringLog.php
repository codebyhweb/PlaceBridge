<?php

namespace app\models;

class MonitoringLog extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $placement_id = 0;
    public int $user_id = 0;
    public ?string $period = null;
    public ?int $week_no = null;
    public ?string $content = null;
    public ?string $supervisor_comment = null;
    public string $status = 'pending';
    public ?string $attachment_path = null;
    public ?string $attachment_name = null;
    public ?string $attachment_mime = null;
    public int $attachment_size = 0;
    public ?string $week_ending = null;
    public string $attachment_flagged = '';
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'monitoring_logs';
    }

    public function attributes(): array
    {
        return [
            'placement_id', 'user_id', 'period', 'week_no', 'content', 'supervisor_comment',
            'status', 'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size',
            'week_ending', 'attachment_flagged', 'updated_at',
        ];
    }

    public function hasAttachment(): bool
    {
        return !empty($this->attachment_path);
    }

    public function placement(): ?Placement
    {
        return Placement::find($this->placement_id);
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }
}
