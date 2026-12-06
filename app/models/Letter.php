<?php

namespace app\models;

/**
 * Letter addressed to ONE industry partner. A student may create any number of
 * these (one per organisation they apply to).
 */
class Letter extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public ?int $partner_id = null;
    public ?int $template_id = null;
    public string $recipient_name = '';
    public ?string $recipient_address = null;
    public ?string $reference = null;
    public ?string $subject = null;
    public ?string $body = null;
    public string $status = 'draft';
    public ?string $sent_at = null;
    public ?string $generated_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    // Virtual: computed by the service when rendering.
    public ?string $response_note = null;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';

    public static function tableName(): string
    {
        return 'letters';
    }

    public function attributes(): array
    {
        return [
            'user_id', 'partner_id', 'template_id', 'recipient_name', 'recipient_address',
            'reference', 'subject', 'body', 'status', 'sent_at', 'generated_at', 'updated_at',
        ];
    }

    public function rules(): array
    {
        return ['user_id' => [self::RULE_REQUIRED], 'recipient_name' => [self::RULE_REQUIRED]];
    }

    public static function forUser(int $userId): array
    {
        try {
            return db()->fetchAll(
                'SELECT l.*, o.name AS partner_name, o.city AS partner_city
                 FROM letters l LEFT JOIN organizations o ON o.id = l.partner_id
                 WHERE l.user_id = ? ORDER BY l.id DESC',
                [$userId]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function industryName(): string
    {
        return trim((string) ($this->recipient_name ?: $this->response_note ?: ''));
    }

    public static function nextReference(string $matric): string
    {
        $prefix = 'ACU/LT/' . date('Y') . '/';
        try {
            $row = db()->fetchOne(
                'SELECT reference FROM letters WHERE reference LIKE ? ORDER BY id DESC LIMIT 1',
                [$prefix . '%']
            );
        } catch (\Throwable $e) {
            $row = null;
        }
        $next = 1;
        if ($row) {
            $parts = explode('/', (string) $row['reference']);
            $next = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_ISSUED => 'Issued',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_DECLINED => 'Declined',
            default => ucfirst($status),
        };
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }
}
