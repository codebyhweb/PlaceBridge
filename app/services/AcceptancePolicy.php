<?php

namespace app\services;

use app\models\ActivityLog;
use app\models\SiwesSetting;

/**
 * Acceptance letter review policy and file naming.
 *
 * siwes_settings.acceptance_approval_mode:
 *   auto   — a letter that passes the upload checks is approved on arrival, so
 *            the practical sections unlock immediately.
 *   manual — letters wait in `uploaded` until the SIWES office verifies them.
 *
 * Files are stored under storage/uploads/acceptance/<year>/ and named from the
 * student's own details (name, matric number, organisation), so the office can
 * identify a letter without opening the database.
 */
class AcceptancePolicy
{
    /** Relative folder that holds every uploaded acceptance letter. */
    public const FOLDER = 'storage/uploads/acceptance';

    /** Where superseded files are moved instead of being deleted. */
    public const OLD_FOLDER = 'storage/uploads/acceptance/old';

    public const MODE_AUTO = 'auto';
    public const MODE_MANUAL = 'manual';

    /* ------------------------------------------------------------ policy */

    public static function mode(?string $programme = null): string
    {
        $mode = $programme !== null && $programme !== ''
            ? (string) (ProgrammeSettings::get($programme, 'acceptance_approval_mode', self::MODE_MANUAL) ?? self::MODE_MANUAL)
            : (string) (SiwesSetting::get('acceptance_approval_mode', self::MODE_MANUAL) ?? self::MODE_MANUAL);
        return $mode === self::MODE_AUTO ? self::MODE_AUTO : self::MODE_MANUAL;
    }

    public static function isAuto(?string $programme = null): bool
    {
        return self::mode($programme) === self::MODE_AUTO;
    }

    /** The status a freshly uploaded letter receives under the current mode. */
    public static function statusForSubmission(?string $programme = null): string
    {
        return self::isAuto($programme) ? 'approved' : 'uploaded';
    }

    public static function label(?string $mode = null): string
    {
        $mode = $mode ?? self::mode();
        return $mode === self::MODE_AUTO
            ? 'Auto-approve on upload'
            : 'Manual verification by the office';
    }

    /**
     * Bring every existing letter in line with a mode.
     *
     * auto   → letters still awaiting review become approved.
     * manual → approved letters go back to awaiting review (rejected histories
     *          are left alone: they were a deliberate decision).
     *
     * @return int number of rows changed
     */
    public static function syncMode(string $mode): int
    {
        $changed = 0;
        try {
            if ($mode === self::MODE_AUTO) {
                $changed = (int) db()->query(
                    "UPDATE acceptance_letters SET status = 'approved', updated_at = ? WHERE status = 'uploaded'",
                    [date('Y-m-d H:i:s')]
                )->rowCount();
            } else {
                $changed = (int) db()->query(
                    "UPDATE acceptance_letters SET status = 'uploaded', updated_at = ? WHERE status = 'approved'",
                    [date('Y-m-d H:i:s')]
                )->rowCount();
            }
        } catch (\Throwable $e) {
            return 0;
        }

        if ($changed > 0) {
            try {
                ActivityLog::log(
                    'acceptance.mode_sync',
                    $changed . ' acceptance letter(s) set to ' . $mode . ' handling',
                    'acceptance',
                    0
                );
            } catch (\Throwable $e) {
                // Logging is best effort.
            }
        }
        return $changed;
    }

    /* ------------------------------------------------------- file naming */

    /**
     * Build a human-readable file name from the student's details.
     *
     *   SURNAME_Firstname_Matric_Organisation_YYYY-MM-DD.ext
     *
     * $student may be a User model or an associative row with first_name,
     * middle_name, last_name, matric_number/username.
     */
    public static function fileBaseName($student, string $organisation, ?string $date = null): string
    {
        $grab = static function (string $key) use ($student): string {
            if (is_array($student)) {
                return (string) ($student[$key] ?? '');
            }
            return (string) ($student->{$key} ?? '');
        };

        $last = self::slug($grab('last_name'));
        $first = self::slug($grab('first_name'));
        $matric = self::slug($grab('matric_number') !== '' ? $grab('matric_number') : $grab('username'));
        $org = self::slug($organisation);
        $when = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? (string) $date : date('Y-m-d');

        $parts = array_filter([strtoupper($last), $first, $matric, $org, $when], static fn ($p) => $p !== '');
        $name = implode('_', $parts);

        return mb_substr($name !== '' ? $name : 'acceptance-letter', 0, 140);
    }

    /** Uppercase, alphanumeric-and-dash only. */
    private static function slug(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $value = preg_replace('/[^A-Za-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }

    /**
     * Ensure a directory exists and is writable.
     * Returns the absolute path, or null when it cannot be created.
     */
    public static function ensureDir(string $relative): ?string
    {
        $abs = Letterhead::root() . '/' . ltrim($relative, '/');
        if (!is_dir($abs) && !@mkdir($abs, 0775, true) && !is_dir($abs)) {
            return null;
        }
        return is_writable($abs) ? $abs : null;
    }

    /**
     * Absolute folder for new uploads, bucketed by year so the folder stays
     * navigable after several sessions.
     */
    public static function currentDir(): ?string
    {
        return self::ensureDir(self::FOLDER . '/' . date('Y'));
    }

    /** Older file naming: acc_<userId>_<random>.<ext> → an unnamed student blob. */
    public static function isLegacyName(string $basename): bool
    {
        return (bool) preg_match('/^acc_\d+_[0-9a-f]{6,}\.[A-Za-z0-9]+$/', $basename);
    }

    /** Free file name inside $dir: appends -2, -3 … when the name is taken. */
    public static function uniquePath(string $dir, string $base, string $ext): string
    {
        $candidate = $base . '.' . $ext;
        $n = 1;
        while (is_file($dir . '/' . $candidate)) {
            $n++;
            $candidate = $base . '-' . $n . '.' . $ext;
        }
        return $candidate;
    }

    /**
     * Move a stored letter into the archive folder instead of deleting it.
     * The relative path of the moved file is returned, or null on failure.
     */
    public static function archive(?string $relativePath): ?string
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return null;
        }
        $abs = Letterhead::root() . '/' . ltrim($relativePath, '/');
        if (!is_file($abs)) {
            return null;
        }
        $archiveDir = self::ensureDir(self::OLD_FOLDER);
        if ($archiveDir === null) {
            return null;
        }

        $base = pathinfo($abs, PATHINFO_FILENAME);
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $target = self::uniquePath($archiveDir, $base . '_' . date('Ymd-His'), $ext);

        return @rename($abs, $archiveDir . '/' . $target)
            ? self::OLD_FOLDER . '/' . $target
            : null;
    }
}
