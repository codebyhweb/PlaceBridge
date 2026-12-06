<?php

use core\Application;

/**
 * Put every existing student on the SIWES programme.
 *
 * Until now `users.program_id` was left empty for students created without a
 * matching `programs` row, so they fell outside the programme reports entirely.
 * This backfills:
 *
 *   1. users.program_id  — the SIWES `programs` row for the student's
 *                          department + level (created when missing);
 *   2. student_sessions.program_id — same value on their session records.
 *
 * Nothing is overwritten: a student already pointing at a programme keeps it.
 * Students whose department or level is unknown are left for the enrolment
 * screen, which asks them to choose.
 */
class m0020_backfill_student_programmes
{
    public function up()
    {
        $db = Application::$app->db;

        try {
            $db->pdo->query('SELECT program_id FROM users LIMIT 1');
        } catch (\Throwable $e) {
            return; // Schema not ready yet.
        }

        $siwes = 'SIWES';

        // 1. Make sure a SIWES program row exists for every department/level we
        //    are about to link, so no student ends up pointing at nothing.
        //
        //    A student with no level on their profile uses the level from their
        //    most recent session record, then the level of any SIWES programme
        //    already running in their department.
        $pairs = [];
        try {
            $pairs = $db->fetchAll(
                "SELECT DISTINCT department_id, level
                 FROM users
                 WHERE account_type = 'student'
                   AND department_id IS NOT NULL AND department_id > 0
                   AND level IS NOT NULL AND level <> ''"
            );
        } catch (\Throwable $e) {
            $pairs = [];
        }

        // Fall back: level borrowed from the student's session record.
        try {
            $db->pdo->exec(
                "UPDATE users
                 SET level = (
                         SELECT ss.level FROM student_sessions ss
                         WHERE ss.user_id = users.id AND ss.level IS NOT NULL AND ss.level <> ''
                         ORDER BY ss.id DESC LIMIT 1
                     )
                 WHERE account_type = 'student'
                   AND (level IS NULL OR level = '')
                   AND EXISTS (
                         SELECT 1 FROM student_sessions ss
                         WHERE ss.user_id = users.id AND ss.level IS NOT NULL AND ss.level <> ''
                     )"
            );
        } catch (\Throwable $e) {
            // Columns may differ on older databases.
        }

        // Fall back again: any SIWES level running in the same department.
        try {
            $db->pdo->exec(
                "UPDATE users
                 SET level = (
                         SELECT p.level FROM programs p
                         WHERE p.department_id = users.department_id AND UPPER(p.type) = 'SIWES'
                         ORDER BY p.id DESC LIMIT 1
                     )
                 WHERE account_type = 'student'
                   AND (level IS NULL OR level = '')
                   AND department_id IS NOT NULL AND department_id > 0
                   AND EXISTS (
                         SELECT 1 FROM programs p
                         WHERE p.department_id = users.department_id AND UPPER(p.type) = 'SIWES'
                     )"
            );
        } catch (\Throwable $e) {
            // Leave the rest for the enrolment screen.
        }

        // Re-read the pairs now that levels may have been filled in.
        try {
            $pairs = $db->fetchAll(
                "SELECT DISTINCT department_id, level
                 FROM users
                 WHERE account_type = 'student'
                   AND department_id IS NOT NULL AND department_id > 0
                   AND level IS NOT NULL AND level <> ''"
            );
        } catch (\Throwable $e) {
            // Keep the earlier list.
        }

        foreach ($pairs as $pair) {
            $deptId = (int) $pair['department_id'];
            $level = (string) $pair['level'];
            try {
                $exists = $db->fetchOne(
                    'SELECT id FROM programs WHERE department_id = ? AND level = ? AND UPPER(type) = ? LIMIT 1',
                    [$deptId, $level, $siwes]
                );
                if ($exists) {
                    continue;
                }
                $db->query(
                    'INSERT INTO programs (uuid, department_id, level, type, duration_months, status, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$this->uuid(), $deptId, $level, $siwes, 6, 1, date('Y-m-d H:i:s')]
                );
            } catch (\Throwable $e) {
                // Best effort — the enrolment screen falls back to a picker.
            }
        }

        // 2. Point every unassigned student at the SIWES row for their level.
        try {
            $db->pdo->exec(
                "UPDATE users
                 SET program_id = (
                         SELECT p.id FROM programs p
                         WHERE p.department_id = users.department_id
                           AND p.level = users.level
                           AND UPPER(p.type) = 'SIWES'
                         ORDER BY p.status DESC, p.id
                         LIMIT 1
                     ),
                     updated_at = " . $this->now($db) . "
                 WHERE account_type = 'student'
                   AND (program_id IS NULL OR program_id = 0)
                   AND department_id IS NOT NULL AND department_id > 0
                   AND level IS NOT NULL AND level <> ''
                   AND EXISTS (
                         SELECT 1 FROM programs p
                         WHERE p.department_id = users.department_id
                           AND p.level = users.level
                           AND UPPER(p.type) = 'SIWES'
                     )"
            );
        } catch (\Throwable $e) {
            // Retry with a literal timestamp (SQLite/MySQL differences).
            try {
                $db->pdo->exec(
                    "UPDATE users
                     SET program_id = (
                             SELECT p.id FROM programs p
                             WHERE p.department_id = users.department_id
                               AND p.level = users.level
                               AND UPPER(p.type) = 'SIWES'
                             ORDER BY p.status DESC, p.id
                             LIMIT 1
                         )
                     WHERE account_type = 'student'
                       AND (program_id IS NULL OR program_id = 0)
                       AND department_id IS NOT NULL AND department_id > 0
                       AND level IS NOT NULL AND level <> ''
                       AND EXISTS (
                             SELECT 1 FROM programs p
                             WHERE p.department_id = users.department_id
                               AND p.level = users.level
                               AND UPPER(p.type) = 'SIWES'
                         )"
                );
            } catch (\Throwable $e2) {
                // Leave the rest for the enrolment screen.
            }
        }

        // 3. Mirror the assignment onto the session records.
        try {
            $db->pdo->exec(
                'UPDATE student_sessions
                 SET program_id = (SELECT u.program_id FROM users u WHERE u.id = student_sessions.user_id)
                 WHERE program_id IS NULL
                   AND EXISTS (
                         SELECT 1 FROM users u
                         WHERE u.id = student_sessions.user_id AND u.program_id IS NOT NULL
                     )'
            );
        } catch (\Throwable $e) {
            // Best effort.
        }
    }

    public function down()
    {
        // Program assignments are data, not schema — nothing to undo.
    }

    /** CURRENT_TIMESTAMP where the driver understands it. */
    private function now($db): string
    {
        try {
            return $db->fetchOne('SELECT CURRENT_TIMESTAMP AS t')['t'] ? 'CURRENT_TIMESTAMP' : 'CURRENT_TIMESTAMP';
        } catch (\Throwable $e) {
            return 'CURRENT_TIMESTAMP';
        }
    }

    private function uuid(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}
