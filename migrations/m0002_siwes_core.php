<?php

use core\Application;

/**
 * SIWES core schema.
 * Every table carries both an auto-increment `id` and a public `uuid`.
 */
class m0002_siwes_core
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        // ---------------------------------------------------------------- users
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            username VARCHAR(255) NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            first_name VARCHAR(255) NULL,
            last_name VARCHAR(255) NULL,
            phone VARCHAR(50) NULL,
            account_type VARCHAR(30) NOT NULL DEFAULT 'student',
            department_id INTEGER NULL,
            program_id INTEGER NULL,
            status INTEGER NOT NULL DEFAULT 1,
            last_login_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // --------------------------------------------------------------- admins
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(40) NOT NULL DEFAULT 'siwes_officer',
            phone VARCHAR(50) NULL,
            status INTEGER NOT NULL DEFAULT 1,
            last_login_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ---------------------------------------------------------- departments
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS departments (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            code VARCHAR(20) NOT NULL UNIQUE,
            name VARCHAR(255) NOT NULL,
            faculty VARCHAR(255) NULL,
            coordinator_id INTEGER NULL,
            status INTEGER NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ------------------------------------------------------------- programs
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS programs (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            department_id INTEGER NOT NULL,
            level VARCHAR(30) NOT NULL,
            type VARCHAR(20) NOT NULL DEFAULT 'SIWES',
            duration_months INTEGER NOT NULL DEFAULT 6,
            session VARCHAR(20) NULL,
            status INTEGER NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ----------------------------------------------- clearances (step 2)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS clearances (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            department_id INTEGER NOT NULL,
            program_id INTEGER NULL,
            session VARCHAR(20) NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'submitted',
            submitted_at DATETIME NULL,
            approved_at DATETIME NULL,
            approved_by INTEGER NULL,
            remarks TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ------------------------------------- payments + bursary (step 3)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS payments (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            payment_number VARCHAR(40) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            clearance_id INTEGER NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            items TEXT NULL,
            channel VARCHAR(40) NOT NULL DEFAULT 'bank_transfer',
            reference VARCHAR(120) NULL,
            receipt_no VARCHAR(120) NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            confirmed_by INTEGER NULL,
            confirmed_at DATETIME NULL,
            note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // -------------------------------------- document issuance (step 4)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS documents (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            payment_id INTEGER NULL,
            doc_type VARCHAR(60) NOT NULL,
            reference_no VARCHAR(80) NOT NULL UNIQUE,
            issued_at DATETIME NULL,
            issued_by INTEGER NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'issued',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // -------------------------------------------- placements (step 5)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS placements (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            company_name VARCHAR(255) NOT NULL,
            company_address VARCHAR(255) NULL,
            company_contact_name VARCHAR(255) NULL,
            company_contact_phone VARCHAR(50) NULL,
            company_contact_email VARCHAR(255) NULL,
            supervisor_name VARCHAR(255) NULL,
            supervisor_email VARCHAR(255) NULL,
            supervisor_phone VARCHAR(50) NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            approved_by INTEGER NULL,
            approved_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ------------------------------- visits + monitoring logs (step 6)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS visits (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            placement_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            officer_id INTEGER NULL,
            visit_date DATE NULL,
            rating INTEGER NULL,
            findings TEXT NULL,
            recommendations TEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'recorded',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS monitoring_logs (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            placement_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            period VARCHAR(30) NULL,
            week_no INTEGER NULL,
            content TEXT NULL,
            supervisor_comment TEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ------------------------------- defence + assessment (step 7)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS defence_schedules (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            placement_id INTEGER NULL,
            panel VARCHAR(255) NULL,
            venue VARCHAR(255) NULL,
            defence_date DATE NULL,
            defence_time VARCHAR(20) NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'scheduled',
            score DECIMAL(5,2) NULL,
            grade VARCHAR(10) NULL,
            remarks TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ---------------------------------------------- reports (step 8)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS reports (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            placement_id INTEGER NULL,
            title VARCHAR(255) NULL,
            file_path VARCHAR(255) NULL,
            submitted_at DATETIME NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'draft',
            reviewed_by INTEGER NULL,
            review_note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ---------------------------------------- ITF liaison (step 9)
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS itf_records (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            placement_id INTEGER NULL,
            itf_number VARCHAR(80) NULL,
            form_8_status VARCHAR(30) NOT NULL DEFAULT 'pending',
            remitted_at DATETIME NULL,
            acknowledgement_no VARCHAR(120) NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'open',
            note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        // ------------------------------------------------- activity log
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            actor_type VARCHAR(20) NOT NULL DEFAULT 'admin',
            actor_id INTEGER NULL,
            action VARCHAR(80) NOT NULL,
            subject_type VARCHAR(60) NULL,
            subject_id INTEGER NULL,
            description TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    public function down()
    {
        $db = Application::$app->db;
        foreach ([
            'activity_logs', 'itf_records', 'reports', 'defence_schedules',
            'monitoring_logs', 'visits', 'placements', 'documents',
            'payments', 'clearances', 'programs', 'departments', 'admins', 'users',
        ] as $table) {
            $db->pdo->exec("DROP TABLE IF EXISTS $table");
        }
    }
}
