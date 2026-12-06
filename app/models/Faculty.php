<?php

namespace app\models;

class Faculty extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $code = '';
    public string $name = '';
    public int $status = 1;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'faculties';
    }

    public function attributes(): array
    {
        return ['code', 'name', 'status', 'updated_at'];
    }

    public function rules(): array
    {
        return [
            'code' => [self::RULE_REQUIRED],
            'name' => [self::RULE_REQUIRED],
        ];
    }

    public static function active(): array
    {
        return db()->fetchAll('SELECT * FROM faculties WHERE status = 1 ORDER BY name');
    }

    /** Map of id => name, convenient for selects and CSV validation. */
    public static function options(): array
    {
        $out = [];
        foreach (self::active() as $row) {
            $out[(int) $row['id']] = $row['name'];
        }
        return $out;
    }

    /** Map of uppercase code => id. */
    public static function codeMap(): array
    {
        $out = [];
        foreach (self::active() as $row) {
            $out[strtoupper((string) $row['code'])] = (int) $row['id'];
        }
        return $out;
    }

    public static function findByCode(string $code): ?array
    {
        return db()->fetchOne(
            'SELECT * FROM faculties WHERE UPPER(code) = ? LIMIT 1',
            [strtoupper(trim($code))]
        ) ?: null;
    }
}
