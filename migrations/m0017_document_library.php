<?php

use core\Application;

/**
 * The downloadable document library replaces the old per-student "issued
 * documents" register.
 *
 * The office uploads a document once and assigns it to a programme kind
 * ("general" = every student). Students see only the documents that apply to
 * them.
 *
 * tables:
 *   document_library              one row per uploaded document
 *   document_library_targets      programme kinds a document is assigned to
 */
class m0017_document_library
{
    public function up()
    {
        $db = Application::$app->db;
        $pk = $db->pk();

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS document_library (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            title VARCHAR(200) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'general',
            description TEXT NULL,
            file_path VARCHAR(255) NOT NULL,
            file_name VARCHAR(255) NULL,
            mime_type VARCHAR(120) NULL,
            file_size INTEGER NOT NULL DEFAULT 0,
            general INTEGER NOT NULL DEFAULT 1,
            status VARCHAR(20) NOT NULL DEFAULT 'published',
            sort_order INTEGER NOT NULL DEFAULT 0,
            uploaded_by INTEGER NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL
        )");

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS document_library_targets (
            id $pk,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            document_id INTEGER NOT NULL,
            kind_code VARCHAR(40) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        foreach ([
            'CREATE INDEX IF NOT EXISTS idx_doclib_status ON document_library (status)',
            'CREATE INDEX IF NOT EXISTS idx_doclib_general ON document_library (general)',
            'CREATE INDEX IF NOT EXISTS idx_doclib_target_doc ON document_library_targets (document_id)',
            'CREATE INDEX IF NOT EXISTS idx_doclib_target_kind ON document_library_targets (kind_code)',
        ] as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\Throwable $e) {
                // Older MySQL has no IF NOT EXISTS for indexes.
            }
        }
    }

    public function down()
    {
        $db = Application::$app->db;
        $db->pdo->exec('DROP TABLE IF EXISTS document_library_targets');
        $db->pdo->exec('DROP TABLE IF EXISTS document_library');
    }
}
