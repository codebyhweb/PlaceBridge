<?php

namespace app\models;

/**
 * SIWES office notice shown on the student portal.
 * audience: students | coordinators | supervisors | organisations | all
 */
class Announcement extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $title = '';
    public ?string $body = null;
    public string $audience = 'students';
    public string $priority = 'normal';
    public int $pinned = 0;
    public string $status = 'published';
    public ?int $author_id = null;
    public ?string $published_at = null;
    public ?string $expires_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public static function tableName(): string
    {
        return 'announcements';
    }

    public function attributes(): array
    {
        return ['title', 'body', 'audience', 'priority', 'pinned', 'status', 'author_id', 'published_at', 'expires_at', 'updated_at'];
    }

    public function rules(): array
    {
        return ['title' => [self::RULE_REQUIRED]];
    }

    public static function audiences(): array
    {
        return [
            'students' => 'Students',
            'coordinators' => 'Coordinator portal',
            'supervisors' => 'Supervisor portal',
            'organisations' => 'Organisation portal',
            'all' => 'Everyone',
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    public static function priorities(): array
    {
        return ['normal' => 'Normal', 'important' => 'Important', 'urgent' => 'Urgent'];
    }

    /**
     * Published, unexpired notices for one audience, pinned first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function feed(string $audience = 'students', int $limit = 20): array
    {
        try {
            return db()->fetchAll(
                "SELECT * FROM announcements
                 WHERE status = ?
                   AND audience IN (?, 'all')
                   AND (expires_at IS NULL OR expires_at >= ?)
                 ORDER BY pinned DESC, COALESCE(published_at, created_at) DESC
                 LIMIT " . max(1, $limit),
                [self::STATUS_PUBLISHED, $audience, date('Y-m-d')]
            );
        } catch (\Throwable $e) {
            // Table not migrated yet.
            return [];
        }
    }

    public static function publishedCount(string $audience = 'students'): int
    {
        try {
            return (int) (db()->fetchOne(
                "SELECT COUNT(*) AS c FROM announcements
                 WHERE status = ? AND audience IN (?, 'all')
                   AND (expires_at IS NULL OR expires_at >= ?)",
                [self::STATUS_PUBLISHED, $audience, date('Y-m-d')]
            )['c'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function audienceLabel(): string
    {
        return self::audiences()[$this->audience] ?? ucfirst($this->audience);
    }
}
