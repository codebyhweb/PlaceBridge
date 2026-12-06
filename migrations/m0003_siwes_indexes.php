<?php

use core\Application;

/**
 * Indexes that keep the SIWES ledger and list screens fast.
 */
class m0003_siwes_indexes
{
    public function up()
    {
        $db = Application::$app->db;

        $statements = [
            'CREATE INDEX IF NOT EXISTS idx_clearances_user ON clearances (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_clearances_status ON clearances (status)',
            'CREATE INDEX IF NOT EXISTS idx_payments_user ON payments (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_payments_status ON payments (status)',
            'CREATE INDEX IF NOT EXISTS idx_documents_user ON documents (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_placements_user ON placements (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_placements_status ON placements (status)',
            'CREATE INDEX IF NOT EXISTS idx_visits_placement ON visits (placement_id)',
            'CREATE INDEX IF NOT EXISTS idx_monitoring_placement ON monitoring_logs (placement_id)',
            'CREATE INDEX IF NOT EXISTS idx_defence_user ON defence_schedules (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_reports_user ON reports (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_itf_user ON itf_records (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_activity_actor ON activity_logs (actor_type, actor_id)',
        ];

        foreach ($statements as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // Index may already exist under a provider-specific name.
            }
        }
    }

    public function down()
    {
        // Indexes disappear with their tables.
    }
}
