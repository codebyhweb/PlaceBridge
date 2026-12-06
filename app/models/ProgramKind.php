<?php

namespace app\models;

/**
 * Programme catalogue entry for the OTHER programmes (IT, Teaching Practice,
 * Clinical Practice, Housemanship, Field Training, Internship, Professional
 * Placement) alongside SIWES/SWEP.
 */
class ProgramKind extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $code = '';
    public string $name = '';
    public ?string $description = null;
    public int $duration_months = 6;
    public ?string $levels = null;
    public int $status = 1;
    public int $sort_order = 0;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'program_kind_sources';
    }

    public function attributes(): array
    {
        return ['code', 'name', 'description', 'duration_months', 'levels', 'status', 'sort_order', 'updated_at'];
    }

    public function rules(): array
    {
        return ['code' => [self::RULE_REQUIRED], 'name' => [self::RULE_REQUIRED]];
    }

    public static function active(): array
    {
        try {
            return db()->fetchAll('SELECT * FROM program_kind_sources WHERE status = 1 ORDER BY sort_order, name');
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Every kind, including disabled ones (admin screens). */
    public static function every(): array
    {
        try {
            return db()->fetchAll('SELECT * FROM program_kind_sources ORDER BY sort_order, name');
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function findByCode(string $code): ?array
    {
        try {
            $row = db()->fetchOne('SELECT * FROM program_kind_sources WHERE code = ? LIMIT 1', [$code]);
        } catch (\Throwable $e) {
            return null;
        }
        return $row ?: null;
    }
}
