<?php

namespace app\models;

use core\DbModel;

/**
 * Shared behaviour for SIWES records.
 * Tables use an auto-increment `id` plus a public `uuid`.
 */
abstract class AppModel extends DbModel
{
    public ?string $updated_at = null;

    public static function primaryKey(): string
    {
        // Non-static in the framework contract, static in practice.
        return 'id';
    }

    public static function find(int $id): ?static
    {
        if ($id <= 0) {
            return null;
        }
        $row = static::findOne(['id' => $id]);
        return $row ?: null;
    }

    public static function findByUuid(string $uuid): ?static
    {
        if ($uuid === '') {
            return null;
        }
        $row = static::findOne(['uuid' => $uuid]);
        return $row ?: null;
    }

    /**
     * Every model needs a rules() implementation. Records created
     * programmatically are validated at the service layer, so the base
     * declares an empty rule set.
     */
    public function rules(): array
    {
        return [];
    }

    public static function all(string $orderBy = 'id DESC'): array
    {
        return db()->table(static::tableName())->orderBy('id', 'DESC')->get();
    }

    public static function countWhere(array $where = []): int
    {
        $query = db()->table(static::tableName());
        foreach ($where as $column => $value) {
            $query->where($column, $value);
        }
        return $query->count();
    }

    public function touch(): void
    {
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function save(): bool
    {
        $this->touch();
        return parent::save();
    }
}
