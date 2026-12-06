<?php

use app\models\Faculty;
use app\models\SiwesSetting;
use core\Application;

require_once __DIR__ . '/NigerianAcademicData.php';

/**
 * Seeds the full Nigerian university academic structure:
 * faculties -> SIWES departments -> programmes, plus SIWES settings.
 *
 * Idempotent: re-running only fills gaps.
 */
class AcademicStructureSeeder
{
    public function run()
    {
        $db = Application::$app->db;

        $facultyIds  = [];
        $deptIds     = [];
        $deptCreated = 0;
        $progCreated = 0;

        foreach (NigerianAcademicData::faculties() as $facultyCode => [$facultyName, $departments]) {
            // ------------------------------------------------------ faculty
            $existingFaculty = $db->fetchOne('SELECT id FROM faculties WHERE code = ? LIMIT 1', [$facultyCode]);
            if ($existingFaculty) {
                $facultyId = (int) $existingFaculty['id'];
            } else {
                $faculty = new Faculty();
                $faculty->code = $facultyCode;
                $faculty->name = $facultyName;
                $faculty->status = 1;
                $faculty->save();
                $facultyId = (int) $faculty->id;
            }
            $facultyIds[$facultyCode] = $facultyId;

            // --------------------------------------------------- departments
            foreach ($departments as $deptCode => [$deptName, $levels]) {
                $row = $db->fetchOne('SELECT id FROM departments WHERE code = ? LIMIT 1', [$deptCode]);
                if ($row) {
                    $deptId = (int) $row['id'];
                    // Backfill the faculty link if it is missing.
                    $db->query(
                        'UPDATE departments SET faculty_id = ?, faculty = ? WHERE id = ? AND (faculty_id IS NULL OR faculty_id = 0)',
                        [$facultyId, $facultyName, $deptId]
                    );
                } else {
                    // Department model maps `faculty` as a string column too.
                    $db->query(
                        'INSERT INTO departments (uuid, code, name, faculty, faculty_id, status, created_at)
                         VALUES (?, ?, ?, ?, ?, 1, ?)',
                        [$this->uuid(), $deptCode, $deptName, $facultyName, $facultyId, date('Y-m-d H:i:s')]
                    );
                    $deptId = (int) $db->pdo->lastInsertId();
                    $deptCreated++;
                }
                $deptIds[$deptCode] = $deptId;

                // -------------------------------------------------- programmes
                foreach ($levels as $level) {
                    $exists = $db->fetchOne(
                        'SELECT id FROM programs WHERE department_id = ? AND level = ? AND type = ? LIMIT 1',
                        [$deptId, $level, 'SIWES']
                    );
                    if ($exists) {
                        continue;
                    }
                    $db->query(
                        'INSERT INTO programs (uuid, department_id, level, type, duration_months, session, status, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, 1, ?)',
                        [$this->uuid(), $deptId, $level, 'SIWES', 6, '2026/2027', date('Y-m-d H:i:s')]
                    );
                    $progCreated++;
                }
            }
        }

        // -------------------------------------------------------- settings
        $setCreated = 0;
        foreach (NigerianAcademicData::settings() as [$key, $value, $label, $type, $options, $group, $sort]) {
            $exists = $db->fetchOne('SELECT id FROM siwes_settings WHERE setting_key = ? LIMIT 1', [$key]);
            if ($exists) {
                continue;
            }
            $db->query(
                'INSERT INTO siwes_settings (uuid, setting_key, setting_value, label, input_type, options, group_name, sort_order, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$this->uuid(), $key, $value, $label, $type, $options, $group, $sort, date('Y-m-d H:i:s')]
            );
            $setCreated++;
        }
        SiwesSetting::forget();

        echo sprintf(
            "Academic structure: %d faculties, %d new departments, %d new programmes, %d new settings.\n",
            count($facultyIds),
            $deptCreated,
            $progCreated,
            $setCreated
        );
    }

    private function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
