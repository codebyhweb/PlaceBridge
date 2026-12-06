<?php

use core\Application;

/**
 * Tables used by the framework's own services (mail log, settings).
 */
class m0004_service_tables
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS email_logs (
            id $pk,
            uuid VARCHAR(36) NULL UNIQUE,
            recipient VARCHAR(255) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            error_message TEXT NULL,
            attempted_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
            id $pk,
            uuid VARCHAR(36) NULL UNIQUE,
            key_name VARCHAR(120) NOT NULL UNIQUE,
            key_value TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    public function down()
    {
        $db = Application::$app->db;
        $db->pdo->exec("DROP TABLE IF EXISTS email_logs");
        $db->pdo->exec("DROP TABLE IF EXISTS system_settings");
    }
}
