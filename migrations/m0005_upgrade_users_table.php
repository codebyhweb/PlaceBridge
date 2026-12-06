<?php

use core\Application;

/**
 * Brings the original users table up to the SIWES schema.
 * MySQL needs one ALTER per column; SQLite accepts them individually too.
 */
class m0005_upgrade_users_table
{
    private array $columns = [
        'phone' => 'VARCHAR(50) NULL',
        'account_type' => "VARCHAR(30) NOT NULL DEFAULT 'student'",
        'department_id' => 'INTEGER NULL',
        'program_id' => 'INTEGER NULL',
        'last_login_at' => 'DATETIME NULL',
        'updated_at' => 'DATETIME NULL',
    ];

    public function up()
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        $existing = $this->existingColumns('users');

        foreach ($this->columns as $column => $definition) {
            if (in_array($column, $existing, true)) {
                continue;
            }
            try {
                if ($driver === 'mysql') {
                    $db->pdo->exec("ALTER TABLE users ADD COLUMN `$column` $definition");
                } else {
                    $db->pdo->exec("ALTER TABLE users ADD COLUMN $column $definition");
                }
            } catch (\Throwable $e) {
                // Column may exist under a different case; ignore duplicates.
            }
        }

        // Legacy rows need a uuid and a usable account type.
        $db->pdo->exec("UPDATE users SET account_type = 'student' WHERE account_type IS NULL OR account_type = ''");
        $rows = $db->fetchAll('SELECT id FROM users WHERE uuid IS NULL OR uuid = ?', ['']);
        foreach ($rows as $row) {
            $db->query('UPDATE users SET uuid = ? WHERE id = ?', [
                sprintf(
                    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                    mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
                ),
                (int) $row['id'],
            ]);
        }
    }

    private function existingColumns(string $table): array
    {
        $db = Application::$app->db;
        $columns = [];
        try {
            $stmt = $db->query("SELECT * FROM $table LIMIT 1");
            for ($i = 0; $i < $stmt->columnCount(); $i++) {
                $meta = $stmt->getColumnMeta($i);
                if (isset($meta['name'])) {
                    $columns[] = strtolower((string) $meta['name']);
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        return $columns;
    }

    public function down()
    {
        // Reversing this would drop live student data; intentionally a no-op.
    }
}
