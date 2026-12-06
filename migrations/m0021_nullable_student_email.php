<?php

use core\Application;

/**
 * Let a student exist without an email address.
 *
 * Students created by the office (single form or CSV bulk upload) no longer
 * supply an email — the student enters their own in the biodata form on first
 * login. `users.email` was `VARCHAR(255) NOT NULL UNIQUE`, which forced a
 * placeholder address for every imported student; those placeholders are
 * removed here and the column becomes nullable.
 *
 * The UNIQUE index is kept, so the biodata form's duplicate check still holds
 * and a second student cannot claim an address already in use. NULLs are not
 * compared by UNIQUE on either MySQL or SQLite, so any number of students may
 * have no email.
 */
class m0021_nullable_student_email
{
    public function up()
    {
        $db = Application::$app->db;

        // 1. Clear the placeholder addresses written by the earlier importer.
        //    Only the exact generated pattern is touched, so real addresses that
        //    merely contain "pending" are left alone.
        try {
            $db->query("UPDATE users SET email = NULL WHERE email LIKE '%@pending.acu.edu.ng'");
        } catch (\Throwable $e) {
            // Column may still be NOT NULL; step 2 fixes that and we retry below.
        }

        // 2. Make the column nullable, driver-appropriately.
        if ($this->isMysql($db)) {
            $this->makeMysqlNullable($db);
        } else {
            $this->makeSqliteNullable($db);
        }

        // 3. Retry the cleanup now that NULL is permitted.
        try {
            $db->query("UPDATE users SET email = NULL WHERE email LIKE '%@pending.acu.edu.ng'");
        } catch (\Throwable $e) {
            // Best effort.
        }
    }

    public function down()
    {
        // Restoring NOT NULL would require inventing addresses for blank rows;
        // leaving the column nullable is the safer state.
    }

    private function isMysql($db): bool
    {
        try {
            return $db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function makeMysqlNullable($db): void
    {
        // MODIFY keeps the existing UNIQUE index and only relaxes NOT NULL.
        try {
            $db->pdo->exec('ALTER TABLE users MODIFY email VARCHAR(255) NULL');
        } catch (\Throwable $e) {
            // Older MariaDB spellings; try each in turn.
            try {
                $db->pdo->exec('ALTER TABLE users CHANGE email email VARCHAR(255) NULL');
            } catch (\Throwable $e2) {
                // Nothing further we can safely do here.
            }
        }
    }

    /**
     * SQLite cannot ALTER a column's nullability, so the table is rebuilt.
     * Every column of `users` is copied across by name.
     */
    private function makeSqliteNullable($db): void
    {
        try {
            $info = $db->fetchAll('PRAGMA table_info(users)');
        } catch (\Throwable $e) {
            return;
        }
        if (!$info) {
            return;
        }
        foreach ($info as $col) {
            if ($col['name'] === 'email' && (int) $col['notnull'] === 0) {
                return; // Already nullable.
            }
        }

        // Build the column list, relaxing only `email`.
        $definitions = [];
        $names = [];
        foreach ($info as $col) {
            $name = (string) $col['name'];
            $names[] = $name;
            if ($name === 'email') {
                $definitions[] = 'email VARCHAR(255) NULL';
                continue;
            }
            $def = $name . ' ' . ($col['type'] ?: 'TEXT');
            if ((int) $col['notnull'] === 1) {
                $def .= ' NOT NULL';
            }
            if ($col['dflt_value'] !== null) {
                $def .= ' DEFAULT ' . $col['dflt_value'];
            }
            if ((int) $col['pk'] === 1) {
                $def .= ' PRIMARY KEY';
            }
            $definitions[] = $def;
        }

        $columns = implode(', ', $names);
        try {
            $db->pdo->beginTransaction();
            $db->pdo->exec('CREATE TABLE users_m0021 (' . implode(', ', $definitions) . ')');
            $db->pdo->exec("INSERT INTO users_m0021 ($columns) SELECT $columns FROM users");
            $db->pdo->exec('DROP TABLE users');
            $db->pdo->exec('ALTER TABLE users_m0021 RENAME TO users');
            $db->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS users_email_unique ON users(email)');
            $db->pdo->commit();
        } catch (\Throwable $e) {
            try {
                $db->pdo->rollBack();
            } catch (\Throwable $e2) {
                // Ignore.
            }
        }
    }
}
