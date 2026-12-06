<?php

namespace app\models;

/**
 * An academic year, e.g. "2026/2027".
 *
 * Exactly one session can be marked current; new students and logins default
 * to it, and the student portal shows that session to the student.
 */
class AcademicSession extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $name = '';
    public ?string $starts_on = null;
    public ?string $ends_on = null;
    public int $is_current = 0;
    public int $status = 1;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'academic_sessions';
    }

    public function attributes(): array
    {
        return ['name', 'starts_on', 'ends_on', 'is_current', 'status', 'updated_at'];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED, [self::RULE_UNIQUE, 'class' => self::class]],
        ];
    }

    /** The academic year string the app uses when no row exists yet. */
    public static function expectedName(): string
    {
        $month = (int) date('n');
        $year = (int) date('Y');
        $start = $month >= 9 ? $year : $year - 1;
        return $start . '/' . ($start + 1);
    }

    /**
     * All sessions, newest first. Falls back to a single derived entry when the
     * table has not been migrated so the UI never breaks.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allSessions(): array
    {
        try {
            $rows = db()->fetchAll('SELECT * FROM academic_sessions ORDER BY name DESC');
            if ($rows) {
                return $rows;
            }
        } catch (\Throwable $e) {
            // Table missing.
        }

        return [[
            'id' => 0,
            'name' => self::expectedName(),
            'is_current' => 1,
            'status' => 1,
        ]];
    }

    /** The session flagged current, falling back to the derived academic year. */
    public static function current(): array
    {
        try {
            $row = db()->fetchOne('SELECT * FROM academic_sessions WHERE is_current = 1 ORDER BY id LIMIT 1');
            if ($row) {
                return $row;
            }
            $row = db()->fetchOne('SELECT * FROM academic_sessions WHERE status = 1 ORDER BY name DESC LIMIT 1');
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {
            // Table missing.
        }

        return ['id' => 0, 'name' => self::expectedName(), 'is_current' => 1, 'status' => 1];
    }

    public static function currentName(): string
    {
        return (string) (self::current()['name'] ?? self::expectedName());
    }

    /** Names for dropdowns: value => label. */
    public static function options(): array
    {
        $out = [];
        foreach (self::allSessions() as $row) {
            $out[(string) $row['name']] = (string) $row['name'];
        }
        if (!$out) {
            $out[self::expectedName()] = self::expectedName();
        }
        return $out;
    }

    public static function exists(string $name): bool
    {
        if (trim($name) === '') {
            return false;
        }
        try {
            return (bool) db()->fetchOne('SELECT id FROM academic_sessions WHERE name = ? LIMIT 1', [$name]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function findByName(string $name): ?array
    {
        try {
            $row = db()->fetchOne('SELECT * FROM academic_sessions WHERE name = ? LIMIT 1', [$name]);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Does this student already have a record for the given session?
     * A student may appear in many sessions, but only once per session.
     */
    public static function studentHasSession(int $userId, string $sessionName): bool
    {
        try {
            return (bool) db()->fetchOne(
                'SELECT ss.id
                 FROM student_sessions ss
                 JOIN academic_sessions s ON s.id = ss.session_id
                 WHERE ss.user_id = ? AND s.name = ?
                 LIMIT 1',
                [$userId, $sessionName]
            );
        } catch (\Throwable $e) {
            return false;
        }
    }
}
