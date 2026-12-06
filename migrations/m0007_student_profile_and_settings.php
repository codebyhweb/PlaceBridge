<?php

use core\Application;

/**
 * Student academic profile + SIWES programme settings.
 *
 * Adds:
 *   users.middle_name, users.faculty, users.level
 *   departments.faculty_id  (link into the faculties table)
 *   faculties, siwes_settings
 */
class m0007_student_profile_and_settings
{
    private array $userColumns = [
        'middle_name' => 'VARCHAR(100) NULL',
        'faculty'     => 'VARCHAR(150) NULL',
        'level'       => "VARCHAR(30) NULL",
    ];

    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        // ------------------------------------------------- users: new columns
        $existing = $this->existingColumns('users');
        foreach ($this->userColumns as $column => $definition) {
            if (in_array($column, $existing, true)) {
                continue;
            }
            try {
                $db->pdo->exec("ALTER TABLE users ADD COLUMN $column $definition");
            } catch (\Throwable $e) {
                // Already present under a different case.
            }
        }

        // ------------------------------------------------------------- faculties
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS faculties (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            code VARCHAR(20) NOT NULL UNIQUE,
            name VARCHAR(255) NOT NULL,
            status INTEGER NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // -------------------------------------------- departments: faculty id
        $deptCols = $this->existingColumns('departments');
        if (!in_array('faculty_id', $deptCols, true)) {
            try {
                $db->pdo->exec('ALTER TABLE departments ADD COLUMN faculty_id INTEGER NULL');
            } catch (\Throwable $e) {
                // ignore
            }
        }
        if (!in_array('level', $deptCols, true)) {
            // Not used, reserved.
        }

        // -------------------------------------------------------- siwes_settings
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS siwes_settings (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            setting_key VARCHAR(80) NOT NULL UNIQUE,
            setting_value TEXT NULL,
            label VARCHAR(150) NULL,
            input_type VARCHAR(30) NOT NULL DEFAULT 'text',
            options TEXT NULL,
            group_name VARCHAR(60) NOT NULL DEFAULT 'general',
            sort_order INTEGER NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NULL
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_dept_faculty ON departments (faculty_id)',
            'CREATE INDEX IF NOT EXISTS idx_users_level ON users (level)',
            'CREATE INDEX IF NOT EXISTS idx_users_account_type ON users (account_type)',
            'CREATE INDEX IF NOT EXISTS idx_users_dept ON users (department_id)',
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
        $db = Application::$app->db;
        $db->pdo->exec('DROP TABLE IF EXISTS siwes_settings');
        $db->pdo->exec('DROP TABLE IF EXISTS faculties');
    }

    private function existingColumns(string $table): array
    {
        $db = Application::$app->db;
        $columns = [];
        try {
            $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                foreach ($db->pdo->query("SHOW COLUMNS FROM {$table}") as $row) {
                    $columns[] = strtolower($row['Field']);
                }
            } else {
                foreach ($db->pdo->query("PRAGMA table_info({$table})") as $row) {
                    $columns[] = strtolower($row['name']);
                }
            }
        } catch (\Throwable $e) {
            // Table may not exist yet.
        }
        return $columns;
    }
}
