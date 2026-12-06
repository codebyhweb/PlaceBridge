<?php

namespace app\models;

class SupportMessage extends AppModel
{
    public int $id = 0;
    public int $ticket_id = 0;
    public string $author_type = 'student';
    public int $author_id = 0;
    public ?string $author_name = null;
    public ?string $body = null;
    public ?string $attachment_path = null;
    public ?string $attachment_name = null;
    public ?string $attachment_mime = null;
    public int $attachment_size = 0;
    public ?string $created_at = null;

    public const AUTHOR_STUDENT = 'student';
    public const AUTHOR_ADMIN = 'admin';

    public static function tableName(): string
    {
        return 'support_messages';
    }

    public function attributes(): array
    {
        return [
            'ticket_id', 'author_type', 'author_id', 'author_name', 'body',
            'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size',
        ];
    }

    /** Whole conversation for a ticket, oldest first. */
    public static function thread(int $ticketId): array
    {
        return db()->fetchAll(
            'SELECT * FROM support_messages WHERE ticket_id = ? ORDER BY id ASC',
            [$ticketId]
        );
    }

    /** Latest message per ticket, for the list views: [ticket_id => row]. */
    public static function latestByTicket(array $ticketIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $ticketIds)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = db()->fetchAll(
            "SELECT m.* FROM support_messages m
              JOIN (SELECT ticket_id, MAX(id) AS mid FROM support_messages WHERE ticket_id IN ($in) GROUP BY ticket_id) t
                ON t.mid = m.id",
            $ids
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['ticket_id']] = $row;
        }
        return $out;
    }

    public static function countByTicket(array $ticketIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $ticketIds)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = db()->fetchAll(
            "SELECT ticket_id, COUNT(*) AS c FROM support_messages WHERE ticket_id IN ($in) GROUP BY ticket_id",
            $ids
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['ticket_id']] = (int) $row['c'];
        }
        return $out;
    }

    public function hasAttachment(): bool
    {
        return !empty($this->attachment_path);
    }

    public function isFromOffice(): bool
    {
        return $this->author_type === self::AUTHOR_ADMIN;
    }
}
