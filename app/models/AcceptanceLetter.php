<?php

namespace app\models;

class AcceptanceLetter extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public string $organisation_name = '';
    public ?string $file_path = null;
    public ?string $original_name = null;
    public ?string $mime_type = null;
    public int $file_size = 0;
    public ?string $letter_date = null;
    public string $status = 'uploaded';
    public ?int $reviewed_by = null;
    public ?string $review_note = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'acceptance_letters';
    }

    public function attributes(): array
    {
        return [
            'user_id', 'organisation_name', 'file_path', 'original_name', 'mime_type',
            'file_size', 'letter_date', 'status', 'reviewed_by', 'review_note', 'updated_at',
        ];
    }

    public function rules(): array
    {
        return ['organisation_name' => [self::RULE_REQUIRED]];
    }

    public static function forUser(int $userId): array
    {
        return db()->fetchAll(
            'SELECT * FROM acceptance_letters WHERE user_id = ? ORDER BY id DESC',
            [$userId]
        );
    }

    public static function latestForUser(int $userId): ?array
    {
        return db()->fetchOne(
            'SELECT * FROM acceptance_letters WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$userId]
        ) ?: null;
    }

    /** True when the student has uploaded at least one acceptance letter. */
    public static function hasForUser(int $userId): bool
    {
        return (bool) db()->fetchOne(
            'SELECT id FROM acceptance_letters WHERE user_id = ? LIMIT 1',
            [$userId]
        );
    }

    public function sizeLabel(): string
    {
        return self::formatSize((int) $this->file_size);
    }

    /** Human readable size for a byte count. */
    public static function formatSize(int $bytes): string
    {
        $bytes = max(0, $bytes);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return $bytes . ' B';
    }
}
