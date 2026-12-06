<?php

use core\Application;

/**
 * Support becomes a two-way conversation.
 *
 * The original ticket keeps the student's opening message; every follow-up
 * (from either side) is a row in support_messages so the student can reply to
 * the office, ask a follow-up question, or send more evidence.
 */
class m0013_support_conversations
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS support_messages (
            id $pk,
            ticket_id INTEGER NOT NULL,
            author_type VARCHAR(20) NOT NULL DEFAULT 'student',
            author_id INTEGER NOT NULL DEFAULT 0,
            author_name VARCHAR(160) NULL,
            body TEXT NULL,
            attachment_path VARCHAR(255) NULL,
            attachment_name VARCHAR(255) NULL,
            attachment_mime VARCHAR(120) NULL,
            attachment_size INTEGER NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_support_msg_ticket ON support_messages (ticket_id)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // best effort across providers
            }
        }

        // Track who spoke last so the office can spot tickets that await an
        // answer, and the student can see an unread reply.
        $ticketCols = $this->existingColumns('support_tickets', $driver);
        $newCols = [
            'last_author_type' => "VARCHAR(20) NOT NULL DEFAULT 'student'",
            'student_read_at'  => 'DATETIME NULL',
            'admin_read_at'    => 'DATETIME NULL',
        ];
        foreach ($newCols as $column => $definition) {
            if (in_array($column, $ticketCols, true)) {
                continue;
            }
            try {
                $db->pdo->exec("ALTER TABLE support_tickets ADD COLUMN $column $definition");
            } catch (\Throwable $e) {
                // already present
            }
        }

        // Backfill: every existing ticket already has its opening description,
        // and any stored office response becomes the first conversation reply.
        try {
            $tickets = $db->pdo->query('SELECT id, user_id, description, response, created_at FROM support_tickets')->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($tickets as $t) {
                $has = (int) $db->pdo->query('SELECT COUNT(*) FROM support_messages WHERE ticket_id = ' . (int) $t['id'])->fetchColumn();
                if ($has > 0) {
                    continue;
                }
                $this->insert($db, (int) $t['id'], 'student', (int) $t['user_id'], null, (string) $t['description'], (string) ($t['created_at'] ?: date('Y-m-d H:i:s')));
                if (!empty($t['response'])) {
                    $this->insert($db, (int) $t['id'], 'admin', 0, 'SIWES office', (string) $t['response'], date('Y-m-d H:i:s'));
                    $db->pdo->exec("UPDATE support_tickets SET last_author_type = 'admin' WHERE id = " . (int) $t['id']);
                }
            }
        } catch (\Throwable $e) {
            // Backfill is best-effort; new tickets always create their message.
        }
    }

    public function down()
    {
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS support_messages');
    }

    private function insert($db, int $ticketId, string $authorType, int $authorId, ?string $authorName, string $body, string $createdAt): void
    {
        $stmt = $db->pdo->prepare(
            'INSERT INTO support_messages (ticket_id, author_type, author_id, author_name, body, created_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$ticketId, $authorType, $authorId, $authorName, $body, $createdAt]);
    }

    /** @return string[] lower-cased column names, [] when the table is missing. */
    private function existingColumns(string $table, string $driver): array
    {
        $columns = [];
        try {
            if ($driver === 'mysql') {
                foreach (Application::$app->db->pdo->query("SHOW COLUMNS FROM `$table`") as $row) {
                    $columns[] = strtolower((string) $row['Field']);
                }
            } else {
                foreach (Application::$app->db->pdo->query("PRAGMA table_info($table)") as $row) {
                    $columns[] = strtolower((string) $row['name']);
                }
            }
        } catch (\Throwable $e) {
            // Table missing.
        }
        return $columns;
    }
}
