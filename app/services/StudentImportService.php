<?php

namespace app\services;

use app\models\AcademicSession;
use app\models\Department;
use app\models\Faculty;
use app\models\Program;
use app\models\User;

/**
 * Chunked CSV student import.
 *
 * The admin uploads a file once; the browser then asks for batches and
 * renders a live progress bar. All state lives in the session so no
 * temporary file is needed on the server.
 */
class StudentImportService
{
    public const SESSION_KEY = 'student_import';

    /** Columns the importer understands (normalised, lowercase, underscores). */
    public const COLUMNS = [
        'first_name', 'middle_name', 'last_name', 'matric_no', 'email',
        'phone', 'faculty', 'department', 'programme', 'level', 'password', 'paid', 'session',
    ];

    /**
     * Per-column help shown on the import drawer.
     * Columns marked `required` must be filled; the rest may be left empty.
     */
    public const COLUMN_HELP = [
        'first_name'  => ['required' => true,  'note' => "Student's first name. e.g. Chidi"],
        'last_name'   => ['required' => true,  'note' => "Student's surname. e.g. Okonkwo"],
        'middle_name' => ['required' => false, 'note' => 'Middle name. Leave empty if none.'],
        'matric_no'   => ['required' => true,  'note' => 'Matriculation number, unique per student. e.g. ACU/22/SCI/0123'],
        'department'  => ['required' => true,  'note' => 'Department code (CMP, MTH, ACC…) or full name. Faculty is picked from it automatically.'],
        'level'       => ['required' => true,  'note' => 'Level digits only: 100, 200, 300, 400, 500 or 600.'],
        'paid'        => ['required' => false, 'note' => 'yes or no. "yes" records the logbook payment as confirmed; blank means unpaid.'],
    ];

    /** Values accepted in the "paid" column (case-insensitive). */
    public const PAID_TRUE = ['1', 'yes', 'y', 'true', 'paid', 'ok', 'confirmed', 'complete', 'completed'];
    public const PAID_FALSE = ['', '0', 'no', 'n', 'false', 'unpaid', 'pending', 'not paid', 'no paid'];

    public const ALIASES = [
        'matric' => 'matric_no',
        'matric_no' => 'matric_no',
        'matric_number' => 'matric_no',
        'matriculation_number' => 'matric_no',
        'reg_no' => 'matric_no',
        'registration_number' => 'matric_no',
        'surname' => 'last_name',
        'lastname' => 'last_name',
        'firstname' => 'first_name',
        'middlename' => 'middle_name',
        'other_name' => 'middle_name',
        'other_names' => 'middle_name',
        'dept' => 'department',
        'department_code' => 'department',
        'faculty_code' => 'faculty',
        'program' => 'programme',
        'programme' => 'programme',
        'academic_session' => 'session',
        'session_name' => 'session',
        'year' => 'session',
        'academic_year' => 'session',
    ];

    public static function normaliseHeader(string $header): string
    {
        $key = strtolower(trim($header));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';
        $key = trim($key, '_');
        return self::ALIASES[$key] ?? $key;
    }

    /**
     * Parse raw CSV text into a header map + rows.
     *
     * @return array{headers: array<int,string>, rows: array<int,array<int,string>>, skipped: int}
     */
    public static function parse(string $csv): array
    {
        $csv = str_replace(["\r\n", "\r"], "\n", $csv);
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv; // strip BOM

        $lines = str_getcsv($csv, "\n", '"', '');
        $headers = [];
        $rows = [];
        $skipped = 0;

        foreach ($lines as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, ',', '"', '');
            if ($i === 0 || (empty($headers) && $i === 0)) {
                $headers = array_map([self::class, 'normaliseHeader'], $cells);
                continue;
            }
            if (empty($headers)) {
                $headers = array_map([self::class, 'normaliseHeader'], $cells);
                continue;
            }
            if (count($cells) === 1 && trim((string) $cells[0]) === '') {
                continue;
            }
            $rows[] = $cells;
        }

        return ['headers' => $headers, 'rows' => $rows, 'skipped' => $skipped];
    }

    /**
     * Map one CSV row (by header positions) to an associative record.
     */
    public static function rowToRecord(array $headers, array $cells): array
    {
        $record = [];
        foreach ($headers as $index => $name) {
            if ($name === '') {
                continue;
            }
            $record[$name] = trim((string) ($cells[$index] ?? ''));
        }
        return $record;
    }

    /**
     * Validate one record without writing anything.
     *
     * @return array{ok: bool, errors: array<int,string>, resolved: array}
     */
    public static function validate(array $record, array $lookups, array $seen): array
    {
        $errors = [];

        $first  = trim((string) ($record['first_name'] ?? ''));
        $last   = trim((string) ($record['last_name'] ?? ''));
        $matric = trim((string) ($record['matric_no'] ?? ''));
        $email  = strtolower(trim((string) ($record['email'] ?? '')));
        $level  = trim((string) ($record['level'] ?? ''));

        if ($first === '') {
            $errors[] = 'First name is required.';
        }
        if ($last === '') {
            $errors[] = 'Last name is required.';
        }
        if ($matric === '') {
            $errors[] = 'Matric number is required.';
        }
        // Email is optional: the student supplies it in their biodata form.
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email address is invalid.';
        }

        // Department: accept code or full name. The faculty is taken from the
        // department record, so it is never a CSV column.
        $deptKey = strtoupper(trim((string) ($record['department'] ?? '')));
        $deptId = null;
        if ($deptKey === '') {
            $errors[] = 'Department is required.';
        } elseif (isset($lookups['departments'][$deptKey])) {
            $deptId = $lookups['departments'][$deptKey];
        } else {
            $errors[] = 'Unknown department "' . $record['department'] . '".';
        }

        // Faculty follows the department automatically.
        $facId = $deptId !== null ? ($lookups['department_faculty'][$deptId] ?? null) : null;

        // Programme: resolve by department + level.
        $progKey = strtoupper(trim((string) ($record['programme'] ?? '')));
        $progId = null;
        if ($deptId !== null && $level !== '') {
            $key = $deptId . ':' . $level;
            if (isset($lookups['programs'][$key])) {
                $progId = $lookups['programs'][$key];
            }
        }

        // Payment: "paid" is optional and only accepts known yes/no spellings.
        $paidRaw = strtolower(trim((string) ($record['paid'] ?? '')));
        $paid = in_array($paidRaw, self::PAID_TRUE, true);
        if ($paidRaw !== '' && !in_array($paidRaw, self::PAID_TRUE, true) && !in_array($paidRaw, self::PAID_FALSE, true)) {
            $errors[] = 'Paid column must be yes/no (got "' . $record['paid'] . '").';
        }

        // Session: optional per row. Blank means the currently active session.
        $sessionName = trim((string) ($record['session'] ?? ''));
        if ($sessionName === '') {
            $sessionName = \app\models\AcademicSession::currentName();
        } elseif (!\app\models\AcademicSession::exists($sessionName)) {
            $errors[] = 'Unknown academic session "' . $sessionName . '".';
        }

        // Duplicates within the file.
        if ($matric !== '' && isset($seen['matric'][$matric])) {
            $errors[] = 'Duplicate matric number in file (row ' . $seen['matric'][$matric] . ').';
        }
        if ($email !== '' && isset($seen['email'][$email])) {
            $errors[] = 'Duplicate email in file (row ' . $seen['email'][$email] . ').';
        }

        return [
            'ok' => empty($errors),
            'errors' => $errors,
            'resolved' => [
                'first_name' => $first,
                'middle_name' => trim((string) ($record['middle_name'] ?? '')) ?: null,
                'last_name' => $last,
                'username' => $matric,
                'email' => $email !== '' ? $email : null,
                'phone' => trim((string) ($record['phone'] ?? '')) ?: null,
                'faculty_id' => $facId,
                'department_id' => $deptId,
                'program_id' => $progId,
                'level' => $level !== '' ? $level : null,
                'password' => trim((string) ($record['password'] ?? '')),
                'programme' => $progKey,
                'paid' => $paid,
                'session' => $sessionName,
            ],
        ];
    }

    public static function lookups(): array
    {
        $departments = [];
        $departmentFaculty = [];
        foreach (Department::active() as $row) {
            $code = is_object($row) ? (string) $row->code : (string) ($row['code'] ?? '');
            $name = is_object($row) ? (string) $row->name : (string) ($row['name'] ?? '');
            $id   = is_object($row) ? (int) $row->id : (int) ($row['id'] ?? 0);
            $facId = is_object($row) ? (int) ($row->faculty_id ?? 0) : (int) ($row['faculty_id'] ?? 0);
            $departments[strtoupper($code)] = $id;
            $departments[strtoupper($name)] = $id;
            if ($facId > 0) {
                $departmentFaculty[$id] = $facId;
            }
        }

        $programs = [];
        foreach (db()->fetchAll('SELECT id, department_id, level, type FROM programs WHERE status = 1') as $row) {
            $programs[(int) $row['department_id'] . ':' . (string) $row['level']] = (int) $row['id'];
            // Also index by programme type so "SIWES" resolves when level matches.
            $programs[strtoupper((string) $row['type']) . ':' . (int) $row['department_id'] . ':' . (string) $row['level']] = (int) $row['id'];
        }

        return [
            'departments' => $departments,
            'department_faculty' => $departmentFaculty,
            'programs' => $programs,
        ];
    }

    public static function profile(): array
    {
        return $_SESSION[self::SESSION_KEY] ?? [];
    }

    public static function clear(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    public static function store(array $state): void
    {
        $_SESSION[self::SESSION_KEY] = $state;
    }
}
