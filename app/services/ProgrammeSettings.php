<?php

namespace app\services;

use app\models\ProgramKind;
use app\models\SiwesSetting;

/**
 * Per-programme settings.
 *
 * The SIWES programme keeps its options in the plain `siwes_settings` rows.
 * Every other programme kind (IT, SWEP, Teaching Practice, …) stores the same
 * keys under the setting key `programme.<CODE>.<key>`, so one settings screen
 * can serve every programme without duplicating the table.
 *
 * Values that are not overridden fall back to the programme's own catalogue
 * default (duration_months from program_kind_sources) and then to the SIWES
 * value, so a new programme inherits sensible behaviour instead of blanks.
 */
class ProgrammeSettings
{
    public const DEFAULT_CODE = 'SIWES';

    /** Setting keys an individual programme may override. */
    public const KEYS = [
        'min_duration_months',
        'max_duration_months',
        'logbook_fee',
        'acceptance_approval_mode',
        'logbook_approval_mode',
        'require_payment_before_logbook',
    ];

    /** Human labels used on the programme settings screen. */
    public const LABELS = [
        'min_duration_months'            => 'Minimum placement duration (months)',
        'max_duration_months'            => 'Maximum placement duration (months)',
        'logbook_fee'                    => 'Logbook fee (₦)',
        'acceptance_approval_mode'       => 'Acceptance letter handling',
        'logbook_approval_mode'          => 'Logbook approval',
        'require_payment_before_logbook' => 'Require payment before the logbook',
    ];

    public const SELECT_OPTIONS = [
        'acceptance_approval_mode' => ['manual' => 'Manual — the office verifies each letter', 'auto' => 'Auto-approve on upload'],
        'logbook_approval_mode'    => ['manual' => 'Manual — the office approves each entry', 'auto' => 'Auto-approve on submission'],
    ];

    public const BOOLEAN_KEYS = ['require_payment_before_logbook'];

    /** Normalise a programme code coming from a form / query string. */
    public static function normalize(string $code): string
    {
        $code = preg_replace('/[^A-Za-z0-9_]/', '', strtoupper(trim($code))) ?: self::DEFAULT_CODE;
        return $code === '' ? self::DEFAULT_CODE : $code;
    }

    /** True when the code is SIWES itself (which uses the shared rows). */
    public static function isDefault(string $code): bool
    {
        return self::normalize($code) === self::DEFAULT_CODE;
    }

    /** Fully qualified setting key for a programme. */
    public static function key(string $code, string $key): string
    {
        $code = self::normalize($code);
        return self::isDefault($code) ? $key : 'programme.' . $code . '.' . $key;
    }

    /**
     * Read one setting for a programme.
     * Order: explicit programme value → SIWES value → $default.
     */
    public static function get(string $code, string $key, $default = null)
    {
        $code = self::normalize($code);
        if (!self::isDefault($code)) {
            $value = SiwesSetting::get(self::key($code, $key));
            if ($value !== null && $value !== '') {
                return $value;
            }
        }
        $value = SiwesSetting::get($key);
        if ($value !== null && $value !== '') {
            return $value;
        }
        return $default;
    }

    /** True when the programme has its own value for this key. */
    public static function isOverridden(string $code, string $key): bool
    {
        $code = self::normalize($code);
        if (self::isDefault($code)) {
            return false;
        }
        $value = SiwesSetting::get(self::key($code, $key));
        return $value !== null && $value !== '';
    }

    /** Save (or clear) a programme's own value for one key. */
    public static function put(string $code, string $key, $value): void
    {
        $code = self::normalize($code);
        if (self::isDefault($code)) {
            SiwesSetting::put($key, (string) $value);
            return;
        }
        SiwesSetting::put(self::key($code, $key), $value === null ? '' : (string) $value);
    }

    /**
     * Everything the settings screen needs for one programme.
     *
     * @return array{code:string, name:string, values:array, inherited:array, kind:?array}
     */
    public static function snapshot(string $code): array
    {
        $code = self::normalize($code);
        $kind = ProgramKind::findByCode($code);

        $values = [];
        $inherited = [];
        foreach (self::KEYS as $key) {
            $values[$key] = (string) (self::get($code, $key, '') ?? '');
            $inherited[$key] = !self::isOverridden($code, $key);
        }

        // A brand-new programme starts from its catalogue duration.
        if (!self::isDefault($code) && $kind) {
            if (!self::isOverridden($code, 'min_duration_months') && $values['min_duration_months'] === '') {
                $values['min_duration_months'] = (string) (int) $kind['duration_months'];
            }
            if (!self::isOverridden($code, 'max_duration_months') && $values['max_duration_months'] === '') {
                $values['max_duration_months'] = (string) ((int) $kind['duration_months'] + 2);
            }
        }

        return [
            'code' => $code,
            'name' => self::isDefault($code)
                ? 'SIWES'
                : (string) ($kind['name'] ?? str_replace('_', ' ', $code)),
            'values' => $values,
            'inherited' => $inherited,
            'kind' => $kind,
        ];
    }

    /** Every programme the settings screen can edit: SIWES first, then the rest. */
    public static function programmes(): array
    {
        $out = [[
            'code' => self::DEFAULT_CODE,
            'name' => 'SIWES',
            'status' => 1,
        ]];
        foreach (ProgramKind::every() as $kind) {
            $out[] = [
                'code' => self::normalize((string) $kind['code']),
                'name' => (string) $kind['name'],
                'status' => (int) $kind['status'],
            ];
        }
        return $out;
    }

    /**
     * Which programme a student belongs to. The student's programme row carries
     * a `type` (SIWES by default); unknown values fall back to SIWES.
     */
    public static function forUser($user): string
    {
        $type = '';
        try {
            $type = (string) ($user->program()?->type ?? '');
        } catch (\Throwable $e) {
            $type = '';
        }
        $type = self::normalize($type);
        if (self::isDefault($type)) {
            return self::DEFAULT_CODE;
        }
        return ProgramKind::findByCode($type) ? $type : self::DEFAULT_CODE;
    }

    /**
     * Apply saved overrides for a programme.
     * A blank value clears the override so the programme inherits again.
     *
     * @return int number of keys written
     */
    public static function save(string $code, array $data): int
    {
        $code = self::normalize($code);
        $written = 0;
        foreach (self::KEYS as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if (in_array($key, self::BOOLEAN_KEYS, true)) {
                $value = $value ? '1' : '0';
            }
            $value = is_array($value) ? implode(',', $value) : trim((string) $value);

            if (self::isDefault($code)) {
                SiwesSetting::put($key, $value);
                $written++;
                continue;
            }

            // Blank clears the override.
            if ($value === '') {
                SiwesSetting::put(self::key($code, $key), '');
                continue;
            }
            SiwesSetting::put(self::key($code, $key), $value);
            $written++;
        }
        SiwesSetting::forget();
        return $written;
    }

    /** Add or update a programme kind from the settings screen. */
    public static function saveKind(array $data): array
    {
        $code = self::normalize((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            return ['ok' => false, 'error' => 'Give the programme a code and a name.'];
        }

        $existing = ProgramKind::findByCode($code);
        if ($existing) {
            db()->query(
                'UPDATE program_kind_sources
                 SET name = ?, description = ?, duration_months = ?, levels = ?, status = ?, sort_order = ?, updated_at = ?
                 WHERE code = ?',
                [
                    $name,
                    trim((string) ($data['description'] ?? '')) ?: null,
                    max(1, (int) ($data['duration_months'] ?? 6)),
                    trim((string) ($data['levels'] ?? '')) ?: null,
                    !empty($data['status']) ? 1 : 0,
                    (int) ($data['sort_order'] ?? 0),
                    date('Y-m-d H:i:s'),
                    $code,
                ]
            );
            return ['ok' => true, 'code' => $code, 'created' => false];
        }

        $model = new ProgramKind();
        $model->code = $code;
        $model->name = $name;
        $model->description = trim((string) ($data['description'] ?? '')) ?: null;
        $model->duration_months = max(1, (int) ($data['duration_months'] ?? 6));
        $model->levels = trim((string) ($data['levels'] ?? '')) ?: null;
        $model->status = !empty($data['status']) ? 1 : 0;
        $model->sort_order = (int) ($data['sort_order'] ?? 99);
        $model->save();

        // Give the new programme assignable program rows straight away.
        $rows = self::ensureProgramRows($code);
        return ['ok' => true, 'code' => $code, 'created' => true, 'programs' => $rows];
    }

    /** Enable/disable a programme without deleting its settings. */
    public static function toggleKind(string $code): bool
    {
        $code = self::normalize($code);
        if (self::isDefault($code)) {
            return false;
        }
        $row = ProgramKind::findByCode($code);
        if (!$row) {
            return false;
        }
        $status = (int) $row['status'] === 1 ? 0 : 1;
        db()->query(
            'UPDATE program_kind_sources SET status = ?, updated_at = ? WHERE code = ?',
            [$status, date('Y-m-d H:i:s'), $code]
        );
        // Programmes of a disabled kind are hidden from student-facing lists too.
        db()->query('UPDATE programs SET status = ?, updated_at = ? WHERE UPPER(type) = ?', [$status, date('Y-m-d H:i:s'), $code]);
        return true;
    }

    /* ------------------------------------------------------- statistics */

    /**
     * Counts for one programme, used by the index and show pages.
     *
     * @return array{programs:int, active_programs:int, students:int, placements:int, logbook:int, pending_logbook:int, acceptance:int, documents:int}
     */
    public static function stats(string $code): array
    {
        $code = self::normalize($code);
        $empty = [
            'programs' => 0, 'active_programs' => 0, 'students' => 0, 'placements' => 0,
            'logbook' => 0, 'pending_logbook' => 0, 'acceptance' => 0, 'documents' => 0,
        ];

        try {
            $row = db()->fetchOne('SELECT COUNT(*) AS c, SUM(status) AS active FROM programs WHERE UPPER(type) = ?', [$code]);
            $empty['programs'] = (int) ($row['c'] ?? 0);
            $empty['active_programs'] = (int) ($row['active'] ?? 0);

            // Students are linked through programs.type.
            $students = db()->fetchOne(
                'SELECT COUNT(*) AS c FROM users u JOIN programs p ON p.id = u.program_id WHERE u.account_type = ? AND UPPER(p.type) = ?',
                ['student', $code]
            );
            $empty['students'] = (int) ($students['c'] ?? 0);

            $placements = db()->fetchOne(
                'SELECT COUNT(*) AS c FROM placements pl JOIN users u ON u.id = pl.user_id JOIN programs p ON p.id = u.program_id WHERE UPPER(p.type) = ?',
                [$code]
            );
            $empty['placements'] = (int) ($placements['c'] ?? 0);

            $logs = db()->fetchOne(
                'SELECT COUNT(*) AS c, SUM(CASE WHEN m.status = ? THEN 1 ELSE 0 END) AS pending
                 FROM monitoring_logs m JOIN users u ON u.id = m.user_id JOIN programs p ON p.id = u.program_id
                 WHERE UPPER(p.type) = ?',
                ['pending', $code]
            );
            $empty['logbook'] = (int) ($logs['c'] ?? 0);
            $empty['pending_logbook'] = (int) ($logs['pending'] ?? 0);

            $acceptance = db()->fetchOne(
                'SELECT COUNT(*) AS c FROM acceptance_letters a JOIN users u ON u.id = a.user_id JOIN programs p ON p.id = u.program_id WHERE UPPER(p.type) = ?',
                [$code]
            );
            $empty['acceptance'] = (int) ($acceptance['c'] ?? 0);

            // Library documents assigned to this kind (or to everyone).
            $documents = db()->fetchOne(
                'SELECT COUNT(DISTINCT d.id) AS c FROM document_library d
                 LEFT JOIN document_library_targets t ON t.document_id = d.id
                 WHERE t.kind_code IS NULL OR UPPER(t.kind_code) = ?',
                [$code]
            );
            $empty['documents'] = (int) ($documents['c'] ?? 0);
        } catch (\Throwable $e) {
            return $empty;
        }

        return $empty;
    }

    /**
     * Create one `programs` row per active level for a newly added programme
     * kind, so students can actually be assigned to it.
     */
    public static function ensureProgramRows(string $code): int
    {
        $code = self::normalize($code);
        if (self::isDefault($code)) {
            return 0;
        }
        $kind = ProgramKind::findByCode($code);
        if (!$kind) {
            return 0;
        }

        $levels = array_filter(array_map('trim', explode(',', (string) ($kind['levels'] ?? ''))));
        if (!$levels) {
            $levels = ['300'];
        }

        // Reuse the departments SIWES already runs for, if any.
        $departmentIds = [];
        try {
            foreach (db()->fetchAll('SELECT DISTINCT department_id FROM programs WHERE department_id > 0 LIMIT 50') as $row) {
                $departmentIds[] = (int) $row['department_id'];
            }
        } catch (\Throwable $e) {
            $departmentIds = [];
        }
        if (!$departmentIds) {
            $first = db()->fetchOne('SELECT id FROM departments ORDER BY id LIMIT 1');
            $departmentIds = $first ? [(int) $first['id']] : [];
        }

        $created = 0;
        foreach ($departmentIds as $departmentId) {
            foreach ($levels as $level) {
                $exists = db()->fetchOne(
                    'SELECT id FROM programs WHERE UPPER(type) = ? AND level = ? AND department_id = ? LIMIT 1',
                    [$code, $level, $departmentId]
                );
                if ($exists) {
                    continue;
                }
                $model = new \app\models\Program();
                $model->department_id = $departmentId;
                $model->level = $level;
                $model->type = $code;
                $model->duration_months = max(1, (int) ($kind['duration_months'] ?? 6));
                $model->session = (string) (SiwesSetting::get('current_session', '') ?? '') ?: null;
                $model->status = (int) ($kind['status'] ?? 1);
                $model->save();
                $created++;
            }
        }
        return $created;
    }
}
