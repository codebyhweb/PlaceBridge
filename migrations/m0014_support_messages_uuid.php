<?php

use core\Application;

/**
 * NexaPHP's DbModel always includes a `uuid` column on insert, so
 * support_messages needs one too (m0013 created the table without it).
 */
class m0014_support_messages_uuid
{
    public function up()
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        if (in_array('uuid', $this->columns('support_messages', $driver), true)) {
            return;
        }

        try {
            $db->pdo->exec('ALTER TABLE support_messages ADD COLUMN uuid VARCHAR(36) NULL');
        } catch (\Throwable $e) {
            return; // already present
        }

        // Backfill so the column can carry a unique index like every other table.
        foreach ($db->pdo->query('SELECT id FROM support_messages WHERE uuid IS NULL')->fetchAll(\PDO::FETCH_COLUMN) as $id) {
            $stmt = $db->pdo->prepare('UPDATE support_messages SET uuid = ? WHERE id = ?');
            $stmt->execute([$this->uuid(), (int) $id]);
        }

        try {
            $db->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uniq_support_msg_uuid ON support_messages (uuid)');
        } catch (\Throwable $e) {
            // best effort
        }
    }

    public function down()
    {
        // Leaving the column in place is harmless.
    }

    private function uuid(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }

    /** @return string[] lower-cased column names, [] when the table is missing. */
    private function columns(string $table, string $driver): array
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
