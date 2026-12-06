<?php

use core\Application;

/**
 * Acceptance letter handling.
 *
 * 1. Adds siwes_settings `acceptance_approval_mode`:
 *      auto   — a letter that passes the upload checks is approved on arrival.
 *      manual — letters wait in `uploaded` until the SIWES office verifies them.
 *
 * 2. Creates the upload folders used from now on:
 *      storage/uploads/acceptance/<year>/   new uploads, named from the student
 *      storage/uploads/acceptance/old/      superseded / replaced files
 *
 * Existing rows are brought in line with the mode on apply; later switches are
 * handled by AcceptancePolicy::syncMode(). Renaming of old blob file names is a
 * separate, explicit step (`nexa acceptance:backfill`) because it moves files.
 */
class m0019_acceptance_policy
{
    public function up()
    {
        $db = Application::$app->db;

        $exists = null;
        try {
            $exists = $db->fetchOne('SELECT id FROM siwes_settings WHERE setting_key = ? LIMIT 1', ['acceptance_approval_mode']);
        } catch (\Throwable $e) {
            // Table missing.
        }

        if (!$exists) {
            try {
                $db->query(
                    'INSERT INTO siwes_settings (uuid, setting_key, setting_value, label, input_type, options, group_name, sort_order, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $this->uuid(),
                        'acceptance_approval_mode',
                        'manual',
                        'Acceptance letter approval',
                        'select',
                        'manual,auto',
                        'monitoring',
                        11,
                        date('Y-m-d H:i:s'),
                    ]
                );
            } catch (\Throwable $e) {
                // Already present under another case.
            }
        }

        // Upload folders. Public hosts run the app from a document root that is
        // often not writable, so this is best effort — the service retries and
        // reports a clear error when the student uploads.
        $root = Application::$ROOT_DIR ?? dirname(__DIR__);
        foreach (['storage/uploads/acceptance/' . date('Y'), 'storage/uploads/acceptance/old'] as $folder) {
            $abs = $root . '/' . $folder;
            if (!is_dir($abs)) {
                @mkdir($abs, 0775, true);
            }
        }

        try {
            $db->pdo->query('SELECT status FROM acceptance_letters LIMIT 1');
        } catch (\Throwable $e) {
            return;
        }

        try {
            if (\app\services\AcceptancePolicy::mode() === \app\services\AcceptancePolicy::MODE_AUTO) {
                $db->pdo->exec("UPDATE acceptance_letters SET status = 'approved' WHERE status = 'uploaded'");
            }
        } catch (\Throwable $e) {
            // Best effort; AcceptancePolicy::syncMode() can run again.
        }

        \app\models\SiwesSetting::forget();
    }

    public function down()
    {
        // The setting and folders are harmless to leave in place.
    }

    private function uuid(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}
