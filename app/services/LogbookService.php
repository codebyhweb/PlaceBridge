<?php

namespace app\services;

use app\models\ActivityLog;
use app\models\MonitoringLog;
use app\models\SiwesSetting;

/**
 * Logbook approval policy.
 *
 * siwes_settings.logbook_approval_mode (or programme.<CODE>.logbook_approval_mode):
 *   auto   — every submitted entry is approved immediately (students may edit
 *            freely afterwards; edits are re-approved at once).
 *   manual — entries wait in `pending` until the SIWES office approves them;
 *            an approved entry therefore becomes read-only for the student.
 *
 * Switching modes re-syncs existing records with `syncMode()` so the whole
 * archive follows the setting, not just new entries.
 */
class LogbookService
{
    public const MODE_AUTO = 'auto';
    public const MODE_MANUAL = 'manual';

    public static function mode(?string $programme = null): string
    {
        $mode = $programme !== null && $programme !== ''
            ? (string) (ProgrammeSettings::get($programme, 'logbook_approval_mode', self::MODE_MANUAL) ?? self::MODE_MANUAL)
            : (string) (SiwesSetting::get('logbook_approval_mode', self::MODE_MANUAL) ?? self::MODE_MANUAL);
        return $mode === self::MODE_AUTO ? self::MODE_AUTO : self::MODE_MANUAL;
    }

    public static function isAuto(?string $programme = null): bool
    {
        return self::mode($programme) === self::MODE_AUTO;
    }

    /** The status a newly saved (or edited) entry takes under the current mode. */
    public static function statusForSubmission(?string $programme = null): string
    {
        return self::isAuto($programme) ? 'approved' : 'pending';
    }

    public static function label(?string $mode = null): string
    {
        $mode = $mode ?? self::mode();
        return $mode === self::MODE_AUTO ? 'Auto-approve on submission' : 'Manual approval by the office';
    }

    /**
     * Bring every existing record in line with a mode.
     *
     * auto   → all entries become approved.
     * manual → approved entries go back to pending (awaiting review).
     *
     * @return int number of rows changed
     */
    public static function syncMode(string $mode): int
    {
        $db = db();
        try {
            if ($mode === self::MODE_AUTO) {
                $stmt = $db->query("UPDATE monitoring_logs SET status = 'approved', updated_at = ? WHERE status <> 'approved'", [date('Y-m-d H:i:s')]);
                $changed = (int) $stmt->rowCount();
            } else {
                $stmt = $db->query("UPDATE monitoring_logs SET status = 'pending', updated_at = ? WHERE status = 'approved'", [date('Y-m-d H:i:s')]);
                $changed = (int) $stmt->rowCount();
            }
        } catch (\Throwable $e) {
            return 0;
        }

        if ($changed > 0) {
            ActivityLog::log(
                'logbook.mode_sync',
                'Logbook approval set to ' . $mode . ' — ' . $changed . ' existing entr' . ($changed === 1 ? 'y' : 'ies') . ' updated',
                'setting',
                0
            );
        }
        return $changed;
    }

    /**
     * Whether a student may still edit an entry.
     *
     * auto   — approved entries stay editable: approval happens automatically,
     *          so a student must be able to correct a mistake themselves.
     * manual — only unapproved entries are editable; once the office has checked
     *          an entry it is locked.
     */
    public static function canEdit(MonitoringLog|array $log, ?string $programme = null): bool
    {
        if (self::isAuto($programme)) {
            return true;
        }
        $status = is_array($log) ? (string) ($log['status'] ?? 'pending') : (string) $log->status;
        return $status !== 'approved';
    }

    /** Reason shown when an entry is locked. */
    public static function editBlockReason(): string
    {
        return 'This entry was approved by the SIWES office and is now locked.';
    }
}
