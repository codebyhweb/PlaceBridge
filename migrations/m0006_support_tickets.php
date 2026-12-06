<?php

use core\Application;

/**
 * Student support (complaints) raised from the portal.
 */
class m0006_support_tickets
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS support_tickets (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'Other',
            description TEXT NOT NULL,
            priority VARCHAR(20) NOT NULL DEFAULT 'normal',
            confidential INTEGER NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'open',
            handled_by INTEGER NULL,
            response TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        try {
            $db->pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_user ON support_tickets (user_id)');
            $db->pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_status ON support_tickets (status)');
        } catch (\Throwable $e) {
            // Indexes are best-effort across providers.
        }
    }

    public function down()
    {
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS support_tickets');
    }
}
