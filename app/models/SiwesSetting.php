<?php

namespace app\models;

/**
 * Key/value store for the SIWES programme configuration.
 * Values are strings; input_type tells the admin form how to render them.
 */
class SiwesSetting extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $setting_key = '';
    public ?string $setting_value = null;
    public ?string $label = null;
    public string $input_type = 'text';
    public ?string $options = null;
    public string $group_name = 'general';
    public int $sort_order = 0;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'siwes_settings';
    }

    public function attributes(): array
    {
        return ['setting_key', 'setting_value', 'label', 'input_type', 'options', 'group_name', 'sort_order', 'updated_at'];
    }

    public function rules(): array
    {
        return ['setting_key' => [self::RULE_REQUIRED]];
    }

    /** Cached key => value map for the current request. */
    private static ?array $cache = null;

    public static function rows(): array
    {
        $rows = db()->fetchAll('SELECT * FROM siwes_settings ORDER BY group_name, sort_order, id');
        self::$cache = null;
        return $rows;
    }

    public static function grouped(): array
    {
        $groups = [];
        foreach (self::rows() as $row) {
            $groups[$row['group_name'] ?: 'general'][] = $row;
        }
        return $groups;
    }

    public static function map(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        try {
            foreach (db()->fetchAll('SELECT setting_key, setting_value FROM siwes_settings') as $row) {
                $out[(string) $row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable $e) {
            // Table not migrated yet.
        }
        return self::$cache = $out;
    }

    public static function get(string $key, $default = null)
    {
        $map = self::map();
        return array_key_exists($key, $map) && $map[$key] !== null && $map[$key] !== ''
            ? $map[$key]
            : $default;
    }

    public static function put(string $key, $value): void
    {
        $existing = db()->fetchOne('SELECT id FROM siwes_settings WHERE setting_key = ? LIMIT 1', [$key]);
        if ($existing) {
            db()->query(
                'UPDATE siwes_settings SET setting_value = ?, updated_at = ? WHERE id = ?',
                [(string) $value, date('Y-m-d H:i:s'), (int) $existing['id']]
            );
        } else {
            $model = new self();
            $model->setting_key = $key;
            $model->setting_value = (string) $value;
            $model->save();
        }
        self::$cache = null;
    }

    public static function forget(): void
    {
        self::$cache = null;
    }
}
