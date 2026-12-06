<?php

use core\Application;

/**
 * Academic sessions + per-session student enrolment records.
 *
 * A student is ONE person (users row). Each year they undertake SIWES they get
 * ONE student_sessions row. So a student may have several records across
 * different sessions, but never two in the same session.
 */
class m0012_academic_sessions
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        // ------------------------------------------------- academic sessions
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS academic_sessions (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            name VARCHAR(20) NOT NULL UNIQUE,
            starts_on DATE NULL,
            ends_on DATE NULL,
            is_current INTEGER NOT NULL DEFAULT 0,
            status INTEGER NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // --------------------------------------- student per-session record
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS student_sessions (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            session_id INTEGER NOT NULL,
            level VARCHAR(30) NULL,
            department_id INTEGER NULL,
            program_id INTEGER NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_by INTEGER NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL,
            UNIQUE (user_id, session_id)
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_student_sessions_session ON student_sessions (session_id)',
            'CREATE INDEX IF NOT EXISTS idx_student_sessions_user ON student_sessions (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_academic_sessions_current ON academic_sessions (is_current)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // best effort
            }
        }

        // ------------------------------------------------ seed the sessions
        $this->seedSessions($db);

        // ---------------------------- backfill: one record per existing student
        $current = $db->fetchOne('SELECT id FROM academic_sessions WHERE is_current = 1 ORDER BY id LIMIT 1');
        if ($current) {
            $sessionId = (int) $current['id'];
            $students = $db->fetchAll("SELECT id, level, department_id, program_id FROM users WHERE account_type = 'student'");
            foreach ($students as $s) {
                $existing = $db->fetchOne(
                    'SELECT id FROM student_sessions WHERE user_id = ? AND session_id = ? LIMIT 1',
                    [(int) $s['id'], $sessionId]
                );
                if ($existing) {
                    continue;
                }
                try {
                    $db->query(
                        'INSERT INTO student_sessions (uuid, user_id, session_id, level, department_id, program_id, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [
                            bin2hex(random_bytes(16)),
                            (int) $s['id'],
                            $sessionId,
                            $s['level'] ?: null,
                            $s['department_id'] ?: null,
                            $s['program_id'] ?: null,
                            'active',
                        ]
                    );
                } catch (\Throwable $e) {
                    // A duplicate here means the row already exists.
                }
            }
        }
    }

    public function down()
    {
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS student_sessions');
        Application::$app->db->pdo->exec('DROP TABLE IF EXISTS academic_sessions');
    }

    /**
     * Seed a few sensible sessions and mark the current one. The current session
     * follows the September academic-year boundary used by WorkflowService.
     */
    private function seedSessions($db): void
    {
        $month = (int) date('n');
        $year = (int) date('Y');
        $startYear = $month >= 9 ? $year : $year - 1;

        $years = [$startYear - 1, $startYear, $startYear + 1];
        foreach ($years as $y) {
            $name = $y . '/' . ($y + 1);
            $exists = $db->fetchOne('SELECT id FROM academic_sessions WHERE name = ? LIMIT 1', [$name]);
            if ($exists) {
                continue;
            }
            try {
                $db->query(
                    'INSERT INTO academic_sessions (uuid, name, starts_on, ends_on, is_current, status)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        bin2hex(random_bytes(16)),
                        $name,
                        $y . '-09-01',
                        ($y + 1) . '-08-31',
                        $y === $startYear ? 1 : 0,
                        1,
                    ]
                );
            } catch (\Throwable $e) {
                // Already seeded.
            }
        }

        // Make sure exactly one session is current.
        $currentName = $startYear . '/' . ($startYear + 1);
        try {
            $db->query('UPDATE academic_sessions SET is_current = 0');
            $db->query('UPDATE academic_sessions SET is_current = 1 WHERE name = ?', [$currentName]);
        } catch (\Throwable $e) {
            // ignore
        }
    }
}
