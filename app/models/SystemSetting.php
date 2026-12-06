<?php

namespace app\models;

class SystemSetting extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $key_name = '';
    public string $key_value = '';
    public ?string $created_at = null;

    public static function tableName(): string
    {
        return 'system_settings';
    }

    public function attributes(): array
    {
        return ['key_name', 'key_value'];
    }

    public function rules(): array
    {
        return [
            'key_name' => [self::RULE_REQUIRED, [self::RULE_UNIQUE, 'class' => self::class]],
            'key_value' => [self::RULE_REQUIRED],
        ];
    }

    public function save(): bool
    {
        return parent::save();
    }

    public static function get(string $key, string $default = ''): string
    {
        $setting = self::findOne(['key_name' => $key]);
        return $setting ? $setting->key_value : $default;
    }

    public static function put(string $key, string $value): void
    {
        $setting = self::findOne(['key_name' => $key]) ?: new self();
        $setting->key_name = $key;
        $setting->key_value = $value;
        $setting->save();
    }
}
