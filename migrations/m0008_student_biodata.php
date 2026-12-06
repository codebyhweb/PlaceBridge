<?php

use core\Application;

/**
 * Tracks whether a student has completed the first-login biodata form.
 */
class m0008_student_biodata
{
    public function up()
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        $columns = [];
        try {
            if ($driver === 'mysql') {
                foreach ($db->pdo->query('SHOW COLUMNS FROM users') as $row) {
                    $columns[] = strtolower($row['Field']);
                }
            } else {
                foreach ($db->pdo->query('PRAGMA table_info(users)') as $row) {
                    $columns[] = strtolower($row['name']);
                }
            }
        } catch (\Throwable $e) {
            // Table missing; nothing to alter.
        }

        if (!in_array('profile_completed_at', $columns, true)) {
            try {
                $db->pdo->exec('ALTER TABLE users ADD COLUMN profile_completed_at DATETIME NULL');
            } catch (\Throwable $e) {
                // Already present.
            }
        }

        // Students created before this migration already have names on file,
        // so treat seeded accounts with a phone or department as complete.
        try {
            $db->pdo->exec(
                "UPDATE users SET profile_completed_at = created_at
                 WHERE account_type = 'student'
                   AND profile_completed_at IS NULL
                   AND department_id IS NOT NULL
                   AND phone IS NOT NULL
                   AND phone <> ''"
            );
        } catch (\Throwable $e) {
            // best effort
        }
    }

    public function down()
    {
        // Column removal is provider-specific; left in place intentionally.
    }
}
