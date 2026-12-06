<?php

use core\Application;

/**
 * Logbook approval mode.
 *
 * Adds siwes_settings `logbook_approval_mode`:
 *   auto   — an entry is saved and auto-approved the moment the student submits
 *            it (no supervisor review needed).
 *   manual — entries stay `pending` until the SIWES office approves them.
 *
 * Existing logbook rows are brought in line with the mode on apply, and every
 * later switch re-syncs the old records (LogbookService::syncMode()).
 */
class m0018_logbook_approval_mode
{
    public function up()
    {
        $db = Application::$app->db;

        $exists = null;
        try {
            $exists = $db->fetchOne('SELECT id FROM siwes_settings WHERE setting_key = ? LIMIT 1', ['logbook_approval_mode']);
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
                        'logbook_approval_mode',
                        'manual',
                        'Logbook approval',
                        'select',
                        'manual,auto',
                        'monitoring',
                        10,
                        date('Y-m-d H:i:s'),
                    ]
                );
            } catch (\Throwable $e) {
                // Already present under another case.
            }
        }

        // Table may not exist on a brand-new database; the service repairs later.
        try {
            $db->pdo->query('SELECT status FROM monitoring_logs LIMIT 1');
        } catch (\Throwable $e) {
            return;
        }

        try {
            $mode = \app\models\SiwesSetting::get('logbook_approval_mode', 'manual');
            if ($mode === 'auto') {
                $db->pdo->exec("UPDATE monitoring_logs SET status = 'approved' WHERE status = 'pending'");
            } else {
                $db->pdo->exec("UPDATE monitoring_logs SET status = 'pending' WHERE status = 'approved'");
            }
        } catch (\Throwable $e) {
            // Best effort; LogbookService::syncMode() can be run again.
        }

        \app\models\SiwesSetting::forget();
    }

    public function down()
    {
        // Setting removal is not required; leaving it is harmless.
    }

    private function uuid(): string
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}
