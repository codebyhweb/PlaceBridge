<?php

namespace app\models;

/**
 * A student's enrolment for one academic session.
 *
 * One row per (user, session). The same student may have rows for several
 * sessions — that is how a student accumulates SIWES records year on year —
 * but never two rows for the same session.
 */
class StudentSession extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public int $session_id = 0;
    public ?string $level = null;
    public ?int $department_id = null;
    public ?int $program_id = null;
    public string $status = 'active';
    public ?int $created_by = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

    public static function tableName(): string
    {
        return 'student_sessions';
    }

    public function attributes(): array
    {
        return ['user_id', 'session_id', 'level', 'department_id', 'program_id', 'status', 'created_by', 'updated_at'];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_COMPLETED => 'Completed',
        ];
    }

    /** All enrolment rows for a student, newest session first. */
    public static function forUser(int $userId): array
    {
        try {
            return db()->fetchAll(
                'SELECT ss.*, s.name AS session_name, s.is_current
                 FROM student_sessions ss
                 JOIN academic_sessions s ON s.id = ss.session_id
                 WHERE ss.user_id = ?
                 ORDER BY s.name DESC',
                [$userId]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** The enrolment for one session, or null. */
    public static function forUserSession(int $userId, int $sessionId): ?array
    {
        try {
            $row = db()->fetchOne(
                'SELECT * FROM student_sessions WHERE user_id = ? AND session_id = ? LIMIT 1',
                [$userId, $sessionId]
            );
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Number of sessions a student is enrolled in. */
    public static function countForUser(int $userId): int
    {
        try {
            return (int) (db()->fetchOne(
                'SELECT COUNT(*) AS c FROM student_sessions WHERE user_id = ?',
                [$userId]
            )['c'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Enrol a student in a session, enforcing one record per session.
     *
     * @return array{ok: bool, reason?: string}
     */
    public static function enrol(int $userId, string $sessionName, array $meta = [], ?int $adminId = null): array
    {
        $session = AcademicSession::findByName($sessionName);
        if (!$session) {
            return ['ok' => false, 'reason' => 'Unknown academic session "' . $sessionName . '".'];
        }

        $existing = self::forUserSession($userId, (int) $session['id']);
        if ($existing) {
            return ['ok' => false, 'reason' => 'This student already has a record for ' . $sessionName . '.'];
        }

        try {
            db()->query(
                'INSERT INTO student_sessions (uuid, user_id, session_id, level, department_id, program_id, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    bin2hex(random_bytes(16)),
                    $userId,
                    (int) $session['id'],
                    $meta['level'] ?? null,
                    $meta['department_id'] ?? null,
                    $meta['program_id'] ?? null,
                    self::STATUS_ACTIVE,
                    $adminId,
                ]
            );
            return ['ok' => true];
        } catch (\Throwable $e) {
            // Most likely the UNIQUE(user_id, session_id) constraint.
            return ['ok' => false, 'reason' => 'This student already has a record for ' . $sessionName . '.'];
        }
    }

    /**
     * Move an existing enrolment to another session. Used by the edit drawer so
     * the admin can correct a wrong session — but still cannot duplicate one.
     *
     * @return array{ok: bool, reason?: string}
     */
    public static function changeSession(int $studentSessionId, string $newSessionName): array
    {
        $row = self::find($studentSessionId);
        if (!$row) {
            return ['ok' => false, 'reason' => 'Record not found.'];
        }
        $target = AcademicSession::findByName($newSessionName);
        if (!$target) {
            return ['ok' => false, 'reason' => 'Unknown academic session "' . $newSessionName . '".'];
        }
        if ((int) $target['id'] === (int) $row->session_id) {
            return ['ok' => true];
        }
        $clash = self::forUserSession((int) $row->user_id, (int) $target['id']);
        if ($clash) {
            return ['ok' => false, 'reason' => 'This student already has a record for ' . $newSessionName . '.'];
        }

        try {
            db()->query('UPDATE student_sessions SET session_id = ?, updated_at = ? WHERE id = ?', [
                (int) $target['id'],
                date('Y-m-d H:i:s'),
                (int) $row->id,
            ]);
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'This student already has a record for ' . $newSessionName . '.'];
        }
    }
}
