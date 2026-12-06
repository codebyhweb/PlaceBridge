<?php

use core\Application;

/**
 * Industrial attachment / SIWES request letters addressed to organisations.
 * A student may request several letters (one per organisation).
 */
class m0009_attachment_letters
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS attachment_letters (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            reference VARCHAR(60) NOT NULL UNIQUE,
            organisation_name VARCHAR(255) NOT NULL,
            organisation_address TEXT NULL,
            organisation_city VARCHAR(120) NULL,
            attention VARCHAR(200) NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            duration_months INTEGER NOT NULL DEFAULT 3,
            letter_date DATE NULL,
            body_override TEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'issued',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_letter_user ON attachment_letters (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_letter_status ON attachment_letters (status)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // best effort
            }
        }
    }

    public function down()
    {
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS attachment_letters');
    }
}
