<?php

use core\Application;

/**
 * Acceptance letter uploaded by a student after the organisation replies.
 * Unlocks the placement, logbook, attendance and report areas.
 */
class m0010_acceptance_letters
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS acceptance_letters (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            organisation_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(255) NULL,
            original_name VARCHAR(255) NULL,
            mime_type VARCHAR(120) NULL,
            file_size INTEGER NOT NULL DEFAULT 0,
            letter_date DATE NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'uploaded',
            reviewed_by INTEGER NULL,
            review_note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_acceptance_user ON acceptance_letters (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_acceptance_status ON acceptance_letters (status)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // best effort
            }
        }

        // Letters no longer carry a duration: the student submits the letter
        // to the organisation and the dates come back on the acceptance.
        $columns = [];
        try {
            $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                foreach ($db->pdo->query('SHOW COLUMNS FROM attachment_letters') as $row) {
                    $columns[] = strtolower($row['Field']);
                }
            } else {
                foreach ($db->pdo->query('PRAGMA table_info(attachment_letters)') as $row) {
                    $columns[] = strtolower($row['name']);
                }
            }
        } catch (\Throwable $e) {
            // Table missing.
        }

        foreach (['start_date', 'end_date'] as $col) {
            if (in_array($col, $columns, true)) {
                try {
                    if ($driver === 'mysql') {
                        $db->pdo->exec("ALTER TABLE attachment_letters DROP COLUMN `$col`");
                    } else {
                        $db->pdo->exec("ALTER TABLE attachment_letters DROP COLUMN $col");
                    }
                } catch (\Throwable $e) {
                    // Some providers refuse dropping columns; harmless to keep.
                }
            }
        }
    }

    public function down()
    {
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS acceptance_letters');
    }
}
