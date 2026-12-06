<?php

namespace app\models;

class DefenceSchedule extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public ?int $placement_id = null;
    public ?string $panel = null;
    public ?string $venue = null;
    public ?string $defence_date = null;
    public ?string $defence_time = null;
    public string $status = 'scheduled';
    public ?float $score = null;
    public ?string $grade = null;
    public ?string $remarks = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_HELD = 'held';
    public const STATUS_ASSESSED = 'assessed';
    public const STATUS_ABSENT = 'absent';

    public static function tableName(): string
    {
        return 'defence_schedules';
    }

    public function attributes(): array
    {
        return ['user_id', 'placement_id', 'panel', 'venue', 'defence_date', 'defence_time', 'status', 'score', 'grade', 'remarks', 'updated_at'];
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    public function placement(): ?Placement
    {
        return $this->placement_id ? Placement::find($this->placement_id) : null;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_SCHEDULED => 'Scheduled',
            self::STATUS_HELD => 'Defence held',
            self::STATUS_ASSESSED => 'Assessed',
            self::STATUS_ABSENT => 'Absent',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Nigerian university grading bands for SIWES defence scores.
     */
    public static function gradeFor(?float $score): ?string
    {
        if ($score === null || $score < 0) {
            return null;
        }
        return match (true) {
            $score >= 70 => 'A',
            $score >= 60 => 'B',
            $score >= 50 => 'C',
            $score >= 45 => 'D',
            $score >= 40 => 'E',
            default => 'F',
        };
    }
}
