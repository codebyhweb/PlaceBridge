<?php

use core\Application;

/**
 * Phase 1 additions for the SIWES portal:
 *
 *  - payment_settings          → online (Paystack) vs manual, credentials
 *  - payment_receipts          → receipts issued for confirmed payments
 *  - portals                   → student identity card shown in the portal
 *                                 (passport photo, matric number, programme)
 *  - certificate_registry      → certificate of completion of SIWES
 *  - reissue_documents         → lost/damaged ITF Form 8 & certificate
 *  - program_kind_sources      → OTHER programme types (IT, Teaching Practice,
 *                                 Clinical Practice, Housemanship, Field
 *                                 Training, Internship, Professional Placement)
 *  - programme_directory       → masters/placement list entries for the above
 *
 * Everything is additive (CREATE TABLE IF NOT EXISTS / ADD COLUMN), so it is
 * safe on a database that already has the earlier migrations applied.
 */
class m0015_phase1_portal_documents
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        /* ------------------------------------------------ payment settings */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS payment_settings (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            setting_key VARCHAR(80) NOT NULL UNIQUE,
            setting_value TEXT NULL,
            label VARCHAR(150) NULL,
            input_type VARCHAR(30) NOT NULL DEFAULT 'text',
            secret INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NULL
        )");

        $seeds = [
            ['payment_mode', 'manual', 'Payment mode (manual|online|both)', 'select', 0, 10],
            ['paystack_public_key', '', 'Paystack public key', 'text', 0, 20],
            ['paystack_secret_key', '', 'Paystack secret key', 'password', 1, 30],
            ['paystack_base_url', 'https://api.paystack.co', 'Paystack API base URL', 'text', 0, 40],
            ['logbook_fee', '0', 'SIWES logbook fee (NGN)', 'number', 0, 50],
            ['itf_form8_fee', '0', 'ITF Form 8 fee (NGN)', 'number', 0, 60],
            ['receipt_prefix', 'ACU/SIWES', 'Receipt number prefix', 'text', 0, 70],
            ['auto_issue_receipt', '1', 'Issue receipt automatically on confirmation', 'boolean', 0, 80],
        ];
        foreach ($seeds as [$key, $value, $label, $type, $secret, $order]) {
            try {
                $exists = $db->fetchOne('SELECT id FROM payment_settings WHERE setting_key = ? LIMIT 1', [$key]);
                if ($exists) {
                    continue;
                }
                $db->query(
                    'INSERT INTO payment_settings (uuid, setting_key, setting_value, label, input_type, secret, sort_order, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->uuid(), $key, $value, $label, $type, $secret, $order, date('Y-m-d H:i:s')]
                );
            } catch (\Throwable $e) {
                // Table/provider quirk; seeding is best effort.
            }
        }

        /* ------------------------------------------------- payment receipts */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS payment_receipts (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            receipt_number VARCHAR(80) NOT NULL UNIQUE,
            payment_id INTEGER NULL,
            user_id INTEGER NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            currency VARCHAR(8) NOT NULL DEFAULT 'NGN',
            items TEXT NULL,
            issued_by INTEGER NULL,
            issued_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        /* ------------------------------------ student identity in the portal */
        $this->addColumn('users', 'passport_path', 'VARCHAR(255) NULL');
        $this->addColumn('users', 'matric_number', 'VARCHAR(60) NULL');
        $this->addColumn('users', 'programme_name', 'VARCHAR(180) NULL');

        // Keep matric_number in step with usernames that were used as matric.
        try {
            $db->pdo->exec("UPDATE users SET matric_number = username WHERE (matric_number IS NULL OR matric_number = '') AND username IS NOT NULL AND username <> ''");
        } catch (\Throwable $e) {
            // best effort
        }

        /* --------------------------------------- certificates of completion */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS certificate_registry (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            certificate_number VARCHAR(80) NOT NULL UNIQUE,
            verify_code VARCHAR(40) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            placement_id INTEGER NULL,
            certificate_type VARCHAR(60) NOT NULL DEFAULT 'SIWES_COMPLETION',
            programme VARCHAR(120) NULL,
            session VARCHAR(20) NULL,
            organisation_name VARCHAR(255) NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            issued_by INTEGER NULL,
            issued_at DATETIME NULL,
            revoked_at DATETIME NULL,
            revoke_reason TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        /* ------------------------------------ reissue requests (loss/damage) */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS reissue_documents (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            document_type VARCHAR(60) NOT NULL,
            reference VARCHAR(80) NULL,
            reason TEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'requested',
            processed_by INTEGER NULL,
            processed_at DATETIME NULL,
            note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        /* ----------------------------- other programmes: source definitions */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS program_kind_sources (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            code VARCHAR(40) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            description TEXT NULL,
            duration_months INTEGER NOT NULL DEFAULT 6,
            levels VARCHAR(80) NULL,
            status INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        $kinds = [
            ['IT', 'Industrial Training (IT)', 'University-mandated industrial training outside the SIWES/ITF framework.', 6, '200,300,400', 10],
            ['SWEP', 'Student Work Experience Programme (SWEP)', 'Pre-SIWES exposure for lower levels.', 2, '200', 20],
            ['TEACHING_PRACTICE', 'Teaching Practice (TP)', 'Supervised practice in a school.', 6, '300,400', 30],
            ['CLINICAL_PRACTICE', 'Clinical Practice', 'Supervised clinical placement for health programmes.', 6, '400,500', 40],
            ['HOUSEMANSHIP', 'Housemanship Training', 'Post-graduation internship for medical/dental graduates.', 12, '600', 50],
            ['FIELD_TRAINING', 'Field Training', 'Supervised field work in agriculture, sciences and similar.', 3, '300,400', 60],
            ['INTERNSHIP', 'Internship', 'Supervised internship with an approved organisation.', 6, '300,400', 70],
            ['PROFESSIONAL_PLACEMENT', 'Professional Placement', 'Professional-body or institution-approved placement.', 6, '400,500', 80],
        ];
        foreach ($kinds as [$code, $name, $desc, $months, $levels, $order]) {
            try {
                if ($db->fetchOne('SELECT id FROM program_kind_sources WHERE code = ? LIMIT 1', [$code])) {
                    continue;
                }
                $db->query(
                    'INSERT INTO program_kind_sources (uuid, code, name, description, duration_months, levels, status, sort_order, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->uuid(), $code, $name, $desc, $months, $levels, 1, $order, date('Y-m-d H:i:s')]
                );
            } catch (\Throwable $e) {
                // best effort
            }
        }

        /* -------------------------------------------- industry partners ---- */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS organizations (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            name VARCHAR(255) NOT NULL,
            contact_person VARCHAR(200) NULL,
            email VARCHAR(255) NULL,
            phone VARCHAR(50) NULL,
            city VARCHAR(120) NULL,
            state VARCHAR(120) NULL,
            address TEXT NULL,
            status INTEGER NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        /* --------------------------------------- masters/placement list rows */
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS programme_directory (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            kind_code VARCHAR(40) NOT NULL DEFAULT 'SIWES',
            user_id INTEGER NULL,
            student_name VARCHAR(200) NOT NULL,
            matric_number VARCHAR(60) NULL,
            department VARCHAR(180) NULL,
            level VARCHAR(20) NULL,
            organisation_name VARCHAR(255) NULL,
            city VARCHAR(120) NULL,
            supervisor_name VARCHAR(200) NULL,
            session VARCHAR(20) NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_receipt_user ON payment_receipts (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_receipt_lookup ON payment_receipts (receipt_number)',
            'CREATE INDEX IF NOT EXISTS idx_cert_user ON certificate_registry (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_reissue_user ON reissue_documents (user_id)',
            'CREATE INDEX IF NOT EXISTS idx_directory_kind ON programme_directory (kind_code)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // MySQL does not support IF NOT EXISTS on older versions.
            }
        }
    }

    public function down()
    {
        $db = Application::$app->db;
        foreach ([
            'programme_directory', 'program_kind_sources', 'reissue_documents',
            'certificate_registry', 'payment_receipts', 'payment_settings',
        ] as $table) {
            $db->pdo->exec('DROP TABLE IF EXISTS ' . $table);
        }
    }

    private function addColumn(string $table, string $column, string $definition): void
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $columns = [];
        try {
            if ($driver === 'mysql') {
                foreach ($db->pdo->query("SHOW COLUMNS FROM `$table`") as $row) {
                    $columns[] = strtolower((string) $row['Field']);
                }
            } else {
                foreach ($db->pdo->query('PRAGMA table_info(' . $table . ')') as $row) {
                    $columns[] = strtolower((string) $row['name']);
                }
            }
        } catch (\Throwable $e) {
            return;
        }
        if (in_array($column, $columns, true)) {
            return;
        }
        try {
            $db->pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        } catch (\Throwable $e) {
            // Already present.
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
