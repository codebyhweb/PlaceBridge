<?php

namespace app\models;

class Department extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $code = '';
    public string $name = '';
    public ?string $faculty = null;
    public ?int $faculty_id = null;
    public ?int $coordinator_id = null;
    public int $status = 1;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'departments';
    }

    public function attributes(): array
    {
        return ['code', 'name', 'faculty', 'faculty_id', 'coordinator_id', 'status', 'updated_at'];
    }

    public function rules(): array
    {
        return [
            'code' => [self::RULE_REQUIRED, [self::RULE_UNIQUE, 'class' => self::class]],
            'name' => [self::RULE_REQUIRED],
        ];
    }

    public function coordinator(): ?Admin
    {
        return $this->coordinator_id ? Admin::find($this->coordinator_id) : null;
    }

    public function students(): int
    {
        return User::countWhere(['department_id' => $this->id]);
    }

    /**
     * @return Department[]
     */
    public static function active(): array
    {
        return static::getAll(['status' => 1]);
    }
}
