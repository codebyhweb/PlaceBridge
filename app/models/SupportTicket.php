<?php

namespace app\models;

class SupportTicket extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public string $category = 'Other';
    public string $description = '';
    public string $priority = 'normal';
    public int $confidential = 0;
    public string $status = 'open';
    public ?int $handled_by = null;
    public ?string $response = null;
    public string $last_author_type = 'student';
    public ?string $student_read_at = null;
    public ?string $admin_read_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_OPEN = 'open';
    public const STATUS_ESCALATED = 'escalated';
    public const STATUS_RESOLVED = 'resolved';

    public static function tableName(): string
    {
        return 'support_tickets';
    }

    public function attributes(): array
    {
        return ['user_id', 'category', 'description', 'priority', 'confidential', 'status', 'handled_by', 'response', 'updated_at'];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_OPEN => 'Open',
            self::STATUS_ESCALATED => 'Escalated',
            self::STATUS_RESOLVED => 'Resolved',
        ];
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    /** True when the office spoke last, so the student still owes a reply. */
    public function awaitingStudent(): bool
    {
        return $this->last_author_type === SupportMessage::AUTHOR_ADMIN
            && $this->status !== self::STATUS_RESOLVED;
    }

    /**
     * A ticket the student has not looked at since the office replied.
     * Used for the "new reply" dot on the sidebar.
     */
    public static function unreadReplyCount(int $userId): int
    {
        $row = db()->fetchOne(
            "SELECT COUNT(*) AS c FROM support_tickets
              WHERE user_id = ?
                AND last_author_type = ?
                AND status <> ?
                AND (student_read_at IS NULL OR student_read_at < updated_at)",
            [$userId, SupportMessage::AUTHOR_ADMIN, self::STATUS_RESOLVED]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** Mark the conversation as seen by the student. */
    public function markReadByStudent(): void
    {
        db()->query('UPDATE support_tickets SET student_read_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $this->id]);
        $this->student_read_at = date('Y-m-d H:i:s');
    }

    /** Record that the office just replied (or changed the status). */
    public function touchByOffice(): void
    {
        $now = date('Y-m-d H:i:s');
        db()->query(
            'UPDATE support_tickets SET last_author_type = ?, updated_at = ?, admin_read_at = ? WHERE id = ?',
            [SupportMessage::AUTHOR_ADMIN, $now, $now, $this->id]
        );
        $this->last_author_type = SupportMessage::AUTHOR_ADMIN;
        $this->updated_at = $now;
        $this->admin_read_at = $now;
    }

    /** Record that the student just replied, which re-opens the ticket. */
    public function touchByStudent(string $status = self::STATUS_OPEN): void
    {
        $now = date('Y-m-d H:i:s');
        db()->query(
            'UPDATE support_tickets SET last_author_type = ?, status = ?, updated_at = ?, student_read_at = ? WHERE id = ?',
            [SupportMessage::AUTHOR_STUDENT, $status, $now, $now, $this->id]
        );
        $this->last_author_type = SupportMessage::AUTHOR_STUDENT;
        $this->status = $status;
        $this->updated_at = $now;
        $this->student_read_at = $now;
    }

    /** Flat list shaped for a chat transcript, oldest first. */
    public function messages(): array
    {
        return array_map(function (array $row) {
            $row['is_office'] = ($row['author_type'] ?? '') === SupportMessage::AUTHOR_ADMIN;
            return $row;
        }, SupportMessage::thread($this->id));
    }
}
