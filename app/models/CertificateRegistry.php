<?php

namespace app\models;

/**
 * Certificate of completion of SIWES (and the other programme types).
 * Verify code is public: /verify/certificate?code=XXXX
 */
class CertificateRegistry extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $certificate_number = '';
    public string $verify_code = '';
    public int $user_id = 0;
    public ?int $placement_id = null;
    public string $certificate_type = 'SIWES_COMPLETION';
    public ?string $programme = null;
    public ?string $session = null;
    public ?string $organisation_name = null;
    public ?string $start_date = null;
    public ?string $end_date = null;
    public ?int $issued_by = null;
    public ?string $issued_at = null;
    public ?string $revoked_at = null;
    public ?string $revoke_reason = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'certificate_registry';
    }

    public function attributes(): array
    {
        return [
            'certificate_number', 'verify_code', 'user_id', 'placement_id', 'certificate_type',
            'programme', 'session', 'organisation_name', 'start_date', 'end_date',
            'issued_by', 'issued_at', 'revoked_at', 'revoke_reason', 'updated_at',
        ];
    }

    public function rules(): array
    {
        return ['certificate_number' => [self::RULE_REQUIRED], 'user_id' => [self::RULE_REQUIRED]];
    }

    public static function verifyCode(int $length = 10): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    public static function nextNumber(): string
    {
        $prefix = 'ACU/SIWES/CERT/' . date('Y') . '/';
        try {
            $row = db()->fetchOne(
                'SELECT certificate_number FROM certificate_registry WHERE certificate_number LIKE ? ORDER BY id DESC LIMIT 1',
                [$prefix . '%']
            );
        } catch (\Throwable $e) {
            $row = null;
        }
        $next = 1;
        if ($row) {
            $parts = explode('/', (string) $row['certificate_number']);
            $next = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public static function forUser(int $userId): array
    {
        try {
            return db()->fetchAll('SELECT * FROM certificate_registry WHERE user_id = ? AND revoked_at IS NULL ORDER BY id DESC', [$userId]);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function findByUuid(string $uuid): ?static
    {
        try {
            $row = db()->fetchOne('SELECT * FROM certificate_registry WHERE uuid = ? LIMIT 1', [$uuid]);
        } catch (\Throwable $e) {
            return null;
        }
        return $row ? self::hydrate($row) : null;
    }

    public static function findByCode(string $code): ?self
    {
        try {
            $row = db()->fetchOne('SELECT * FROM certificate_registry WHERE verify_code = ? LIMIT 1', [$code]);
        } catch (\Throwable $e) {
            return null;
        }
        return $row ? static::hydrate($row) : null;
    }

    public static function existing(int $userId, string $session, string $type = 'SIWES_COMPLETION'): ?self
    {
        try {
            $row = db()->fetchOne(
                'SELECT * FROM certificate_registry WHERE user_id = ? AND session = ? AND certificate_type = ? AND revoked_at IS NULL LIMIT 1',
                [$userId, $session, $type]
            );
        } catch (\Throwable $e) {
            return null;
        }
        return $row ? static::hydrate($row) : null;
    }

    public function isRevoked(): bool
    {
        return !empty($this->revoked_at);
    }

    private static function hydrate(array $row): self
    {
        $model = new self();
        foreach ($row as $key => $value) {
            if (property_exists($model, $key)) {
                $model->{$key} = $value;
            }
        }
        return $model;
    }
}
