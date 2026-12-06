<?php

use core\Application;

/**
 * Announcements plus two workflow flags:
 *  - attachment_letters.generated_at  → the introduction/application letter has
 *    been rendered by the system, so the student record can be ticked as done.
 *  - monitoring_logs.attachment_*     → signed + stamped weekly logbook page.
 */
class m0011_announcements_logbook_attachments
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        // --------------------------------------------------------- announcements
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            title VARCHAR(255) NOT NULL,
            body TEXT NULL,
            audience VARCHAR(30) NOT NULL DEFAULT 'students',
            priority VARCHAR(20) NOT NULL DEFAULT 'normal',
            pinned INTEGER NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'published',
            author_id INTEGER NULL,
            published_at DATETIME NULL,
            expires_at DATE NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_announce_status ON announcements (status)',
            'CREATE INDEX IF NOT EXISTS idx_announce_audience ON announcements (audience)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // best effort
            }
        }

        // ------------------------------------------- attachment_letters.generated_at
        $letterCols = $this->existingColumns('attachment_letters', $driver);
        if (!in_array('generated_at', $letterCols, true)) {
            try {
                $db->pdo->exec('ALTER TABLE attachment_letters ADD COLUMN generated_at DATETIME NULL');
            } catch (\Throwable $e) {
                // already present
            }
        }
        // Existing rows were already printed at least once, so backfill them.
        try {
            $db->pdo->exec('UPDATE attachment_letters SET generated_at = COALESCE(letter_date, created_at) WHERE generated_at IS NULL');
        } catch (\Throwable $e) {
            // ignore
        }

        // -------------------------------- monitoring_logs scanned page per week
        $logCols = $this->existingColumns('monitoring_logs', $driver);
        $logNew = [
            'attachment_path'    => 'VARCHAR(255) NULL',
            'attachment_name'    => 'VARCHAR(255) NULL',
            'attachment_mime'    => 'VARCHAR(120) NULL',
            'attachment_size'    => 'INTEGER NOT NULL DEFAULT 0',
            'week_ending'        => 'DATE NULL',
            'attachment_flagged' => "VARCHAR(30) NOT NULL DEFAULT ''",
        ];
        foreach ($logNew as $column => $definition) {
            if (in_array($column, $logCols, true)) {
                continue;
            }
            try {
                $db->pdo->exec("ALTER TABLE monitoring_logs ADD COLUMN $column $definition");
            } catch (\Throwable $e) {
                // already present / provider limitation
            }
        }
    }

    public function down()
    {
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS announcements');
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
