<?php

namespace app\models;

/**
 * Key/value payment configuration (mode, Paystack keys, fees).
 * Kept separate from siwes_settings so the secret key never leaks into a
 * general settings page.
 */
class PaymentSetting extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $setting_key = '';
    public ?string $setting_value = null;
    public ?string $label = null;
    public string $input_type = 'text';
    public int $secret = 0;
    public int $sort_order = 0;
    public ?string $updated_at = null;

    public const MODE_MANUAL = 'manual';
    public const MODE_ONLINE = 'online';
    public const MODE_BOTH = 'both';

    private static ?array $cache = null;

    public static function tableName(): string
    {
        return 'payment_settings';
    }

    public function attributes(): array
    {
        return ['setting_key', 'setting_value', 'label', 'input_type', 'secret', 'sort_order', 'updated_at'];
    }

    public function rules(): array
    {
        return ['setting_key' => [self::RULE_REQUIRED]];
    }

    public static function map(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        try {
            foreach (db()->fetchAll('SELECT setting_key, setting_value FROM payment_settings') as $row) {
                $out[(string) $row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable $e) {
            // Not migrated yet.
        }
        return self::$cache = $out;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $map = self::map();
        if (!array_key_exists($key, $map)) {
            return $default;
        }
        $value = $map[$key];
        return ($value === null || $value === '') ? $default : (string) $value;
    }

    public static function float(string $key, float $default = 0.0): float
    {
        $value = self::get($key);
        return $value === null ? $default : (float) $value;
    }

    /** manual | online | both */
    public static function mode(): string
    {
        $mode = self::get('payment_mode', self::MODE_MANUAL);
        return in_array($mode, [self::MODE_MANUAL, self::MODE_ONLINE, self::MODE_BOTH], true) ? $mode : self::MODE_MANUAL;
    }

    public static function onlineAllowed(): bool
    {
        return in_array(self::mode(), [self::MODE_ONLINE, self::MODE_BOTH], true)
            && self::get('paystack_secret_key') !== null;
    }

    public static function manualAllowed(): bool
    {
        return in_array(self::mode(), [self::MODE_MANUAL, self::MODE_BOTH], true);
    }

    public static function put(string $key, ?string $value): void
    {
        $existing = db()->fetchOne('SELECT id FROM payment_settings WHERE setting_key = ? LIMIT 1', [$key]);
        if ($existing) {
            db()->query(
                'UPDATE payment_settings SET setting_value = ?, updated_at = ? WHERE id = ?',
                [(string) $value, date('Y-m-d H:i:s'), (int) $existing['id']]
            );
        } else {
            $row = new self();
            $row->setting_key = $key;
            $row->setting_value = (string) $value;
            $row->save();
        }
        self::$cache = null;
    }

    public static function forget(): void
    {
        self::$cache = null;
    }
}
