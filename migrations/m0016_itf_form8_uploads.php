<?php

use core\Application;

/**
 * ITF Form 8 is now a document the SIWES office uploads for each student
 * (scanned/issued by ITF); the student downloads that same file as a PDF.
 *
 * Adds to itf_records:
 *   form_8_file_path, form_8_file_name, form_8_mime, form_8_uploaded_at, form_8_uploaded_by
 */
class m0016_itf_form8_uploads
{
    private array $columns = [
        'form_8_file_path'   => 'VARCHAR(255) NULL',
        'form_8_file_name'   => 'VARCHAR(255) NULL',
        'form_8_mime'        => 'VARCHAR(120) NULL',
        'form_8_uploaded_at' => 'DATETIME NULL',
        'form_8_uploaded_by' => 'INTEGER NULL',
    ];

    public function up()
    {
        $db = Application::$app->db;
        $driver = $db->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        $existing = $this->columns($driver);
        foreach ($this->columns as $column => $definition) {
            if (in_array($column, $existing, true)) {
                continue;
            }
            try {
                $db->pdo->exec("ALTER TABLE itf_records ADD COLUMN $column $definition");
            } catch (\Throwable $e) {
                // Already present under another case.
            }
        }
    }

    public function down()
    {
        // Column removal is provider-specific; left in place intentionally.
    }

    /** @return string[] lower-cased column names, [] when the table is missing. */
    private function columns(string $driver): array
    {
        $out = [];
        try {
            if ($driver === 'mysql') {
                foreach (Application::$app->db->pdo->query('SHOW COLUMNS FROM itf_records') as $row) {
                    $out[] = strtolower((string) $row['Field']);
                }
            } else {
                foreach (Application::$app->db->pdo->query('PRAGMA table_info(itf_records)') as $row) {
                    $out[] = strtolower((string) $row['name']);
                }
            }
        } catch (\Throwable $e) {
            // Table missing.
        }
        return $out;
    }
}
