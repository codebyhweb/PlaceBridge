<?php

namespace app\models;

class Program extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $department_id = 0;
    public string $level = '';
    public string $type = 'SIWES';
    public int $duration_months = 6;
    public ?string $session = null;
    public int $status = 1;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'programs';
    }

    public function attributes(): array
    {
        return ['department_id', 'level', 'type', 'duration_months', 'session', 'status', 'updated_at'];
    }

    public function rules(): array
    {
        return [
            'department_id' => [self::RULE_REQUIRED],
            'level' => [self::RULE_REQUIRED],
        ];
    }

    public function department(): ?Department
    {
        return Department::find($this->department_id);
    }

    public function label(): string
    {
        return $this->type . ' — ' . $this->level . ' (' . $this->duration_months . ' months)';
    }
}
