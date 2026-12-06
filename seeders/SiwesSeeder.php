<?php

use app\models\Admin;
use app\models\Department;
use app\models\Program;
use app\models\User;
use app\services\WorkflowService;
use core\Application;
use core\AuthGuard;

/**
 * Seeds the SIWES office accounts and the ACU department list.
 * Safe to run more than once.
 */
class SiwesSeeder
{
    public function run()
    {
        $db = Application::$app->db;

        // ---------------------------------------------------- departments
        $departments = [
            ['CSC', 'Computer Science', 'Computing and Applied Sciences'],
            ['CYB', 'Cyber Security', 'Computing and Applied Sciences'],
            ['IFT', 'Information Technology', 'Computing and Applied Sciences'],
            ['ENG', 'Electrical & Electronic Engineering', 'Engineering'],
            ['MCB', 'Microbiology', 'Natural Sciences'],
            ['MAS', 'Mass Communication', 'Social Sciences'],
            ['ACC', 'Accounting', 'Management Sciences'],
            ['LAW', 'Law', 'Law'],
        ];

        foreach ($departments as [$code, $name, $faculty]) {
            if (Department::findOne(['code' => $code])) {
                continue;
            }
            $dept = new Department();
            $dept->code = $code;
            $dept->name = $name;
            $dept->faculty = $faculty;
            $dept->status = 1;
            $dept->save();
        }

        // ----------------------------------------------------- programmes
        $csc = Department::findOne(['code' => 'CSC']);
        if ($csc && !Program::findOne(['department_id' => $csc->id, 'level' => '400'])) {
            $program = new Program();
            $program->department_id = $csc->id;
            $program->level = '400';
            $program->type = 'SIWES';
            $program->duration_months = 6;
            $program->session = WorkflowService::session();
            $program->status = 1;
            $program->save();
        }

        // ------------------------------------------------- administrators
        // The first entry is the primary sign-in used for demos and hand-over.
        $admins = [
            ['SIWES Administrator', 'admin@acu.edu.ng', Admin::ROLE_SUPER, '123456789'],
            ['SIWES Director', 'siwes@acu.edu.ng', Admin::ROLE_SUPER, 'password123'],
            ['Bursary Officer', 'bursary@acu.edu.ng', Admin::ROLE_BURSARY, 'password123'],
            ['Dr. A. Adeyemi', 'coordinator@acu.edu.ng', Admin::ROLE_COORDINATOR, 'password123'],
        ];

        // Seeded demo passwords must always be known; force them on every run so a
        // previously-seeded database still matches what this seeder prints below.
        $forcePasswordFor = ['admin@acu.edu.ng'];

        foreach ($admins as [$name, $email, $role, $password]) {
            $existing = Admin::findOne(['email' => $email]);
            if ($existing) {
                if (in_array($email, $forcePasswordFor, true)) {
                    $existing->password = password_hash($password, PASSWORD_DEFAULT);
                    $existing->role     = $role;
                    $existing->status   = 1;
                    $existing->save();
                }
                continue;
            }
            $admin = new Admin();
            $admin->name = $name;
            $admin->email = $email;
            $admin->password = password_hash($password, PASSWORD_DEFAULT);
            $admin->role = $role;
            $admin->status = 1;
            $admin->save();
        }

        // Assign the coordinator to Computer Science
        $coordinator = Admin::findOne(['email' => 'coordinator@acu.edu.ng']);
        if ($csc && $coordinator && !$csc->coordinator_id) {
            $csc->coordinator_id = $coordinator->id;
            $csc->save();
        }

        // -------------------------------------------------- demo student
        if (!User::findOne(['email' => 'student@acu.edu.ng'])) {
            $user = new User();
            $user->email = 'student@acu.edu.ng';
            $user->username = 'ACU/22/SCI/0123';
            $user->first_name = 'Chidi';
            $user->last_name = 'Okonkwo';
            $user->phone = '08030000000';
            $user->account_type = 'student';
            $user->department_id = $csc?->id;
            $user->status = 1;
            $user->setPassword('password123');
            $user->save();
        }

        if (PHP_SAPI === 'cli') {
            echo "SIWES seeded." . PHP_EOL;
            echo "  management : admin@acu.edu.ng / 123456789" . PHP_EOL;
            echo "  management : siwes@acu.edu.ng / password123" . PHP_EOL;
            echo "  student    : student@acu.edu.ng / password123" . PHP_EOL;
        }
    }
}
