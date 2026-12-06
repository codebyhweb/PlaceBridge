<?php

namespace app\models;

/**
 * One controlled "industry partner" that students may address letters to.
 * Replaces free typing so students can pick several at once and the office
 * keeps a single curated list.
 */
class IndustryPartner extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $name = '';
    public ?string $contact_person = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $city = null;
    public ?string $state = null;
    public ?string $address = null;
    public int $status = 1;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'organizations';
    }

    public function attributes(): array
    {
        return ['name', 'contact_person', 'email', 'phone', 'city', 'state', 'address', 'status', 'updated_at'];
    }

    public function rules(): array
    {
        return ['name' => [self::RULE_REQUIRED]];
    }

    public static function search(string $q, int $limit = 20): array
    {
        $q = trim($q);
        try {
            if ($q === '') {
                return db()->fetchAll(
                    'SELECT * FROM organizations WHERE status = 1 ORDER BY name LIMIT ' . (int) $limit
                );
            }
            return db()->fetchAll(
                'SELECT * FROM organizations WHERE status = 1 AND (name LIKE ? OR city LIKE ? OR state LIKE ? OR email LIKE ?) ORDER BY name LIMIT ' . (int) $limit,
                ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%', '%' . $q . '%']
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function eligible(): array
    {
        try {
            return db()->fetchAll('SELECT * FROM organizations WHERE status = 1 ORDER BY name');
        } catch (\Throwable $e) {
            return [];
        }
    }
}
