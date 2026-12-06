<?php

namespace app\controllers;

use app\models\ActivityLog;
use app\models\Admin;
use app\models\Clearance;
use app\models\DefenceSchedule;
use app\models\Department;
use app\models\Faculty;
use app\models\MonitoringLog;
use app\models\Payment;
use app\models\Placement;
use app\models\Program;
use app\models\ProgramKind;
use app\models\Report;
use app\models\User;
use app\models\Visit;
use app\services\StudentImportService;
use app\services\WorkflowService;
use core\AuthGuard;
use core\Controller;
use core\Logger;
use core\Request;
use core\ValidationException;

/**
 * The management portal that runs the whole yearly SIWES programme.
 */
class ManageController extends Controller
{
    use ManagePhase1Actions;

    public function __construct()
    {
        $this->layout = 'manage';
        if (!AuthGuard::adminCheck()) {
            redirect('/manage/signin');
        }
    }

    private function admin(): Admin
    {
        return AuthGuard::admin();
    }

    private function denyUnlessAllowed(string $permission): void
    {
        if (!$this->admin()->can($permission)) {
            app()->response->status(403);
            $this->render('manage/forbidden', [
                'title' => 'Access denied',
                'heading' => 'Access denied',
                'subheading' => 'You do not have permission for this section.',
            ]);
            exit;
        }
    }

    /* ------------------------------------------------------ overview */

    public function dashboard()
    {
        // No permission gate here: every signed-in staff member needs a landing
        // page, and the sections themselves are still guarded by denyUnlessAllowed().

        $setupErrors = [];

        $session = '';
        try {
            $session = WorkflowService::session();
        } catch (\Throwable $e) {
            $setupErrors[] = 'settings';
        }

        // Each stat is computed independently so one missing table cannot blank
        // the whole page (the usual cause on a freshly deployed database).
        $count = function (string $key, string $sql, array $params = []) use (&$setupErrors): int {
            try {
                $row = db()->fetchOne($sql, $params);
                return (int) ($row['c'] ?? 0);
            } catch (\Throwable $e) {
                Logger::error('Dashboard stat "' . $key . '" failed: ' . $e->getMessage());
                $setupErrors[] = $key;
                return 0;
            }
        };

        $stats = [
            'students' => $count('students', 'SELECT COUNT(*) AS c FROM users WHERE account_type = ?', ['student']),
            'clearances' => $count('clearances', 'SELECT COUNT(*) AS c FROM clearances WHERE status = ?', [Clearance::STATUS_SUBMITTED]),
            'payments' => $count('payments', 'SELECT COUNT(*) AS c FROM payments WHERE status = ?', [Payment::STATUS_AWAITING]),
            'placements' => $count('placements', 'SELECT COUNT(*) AS c FROM placements WHERE status = ?', [Placement::STATUS_ACTIVE]),
            'defence' => $count('defence', 'SELECT COUNT(*) AS c FROM defence_schedules WHERE status = ?', [DefenceSchedule::STATUS_SCHEDULED]),
            'reports' => $count('reports', 'SELECT COUNT(*) AS c FROM reports WHERE status = ?', [Report::STATUS_SUBMITTED]),
            'documents' => $count('documents', 'SELECT COUNT(*) AS c FROM document_library WHERE status = \'published\''),
        ];

        $recentClearances = [];
        try {
            $recentClearances = db()->fetchAll(
                'SELECT c.*, u.first_name, u.last_name, u.username, d.name AS department
                 FROM clearances c
                 LEFT JOIN users u ON u.id = c.user_id
                 LEFT JOIN departments d ON d.id = c.department_id
                 ORDER BY c.id DESC LIMIT 6'
            );
        } catch (\Throwable $e) {
            Logger::error('Dashboard recent submissions failed: ' . $e->getMessage());
            $setupErrors[] = 'submissions';
        }

        $activity = [];
        try {
            $activity = ActivityLog::recent(8);
        } catch (\Throwable $e) {
            Logger::error('Dashboard activity failed: ' . $e->getMessage());
            $setupErrors[] = 'activity';
        }

        return $this->render('manage/dashboard', [
            'title' => 'Dashboard',
            'heading' => 'SIWES programme overview',
            'subheading' => $session !== '' ? $session . ' session' : 'Current session',
            'stats' => $stats,
            'recentClearances' => $recentClearances,
            'activity' => $activity,
            'setupErrors' => array_values(array_unique($setupErrors)),
        ]);
    }

    /* ------------------------------------------------ step 2 list */

    public function clearances()
    {
        $this->denyUnlessAllowed('clearances');
        $status = (string) ($_GET['status'] ?? '');
        $search = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT c.*, u.first_name, u.last_name, u.username, u.email, d.name AS department
                FROM clearances c
                LEFT JOIN users u ON u.id = c.user_id
                LEFT JOIN departments d ON d.id = c.department_id';
        $countSql = 'SELECT COUNT(*) AS c
                     FROM clearances c
                     LEFT JOIN users u ON u.id = c.user_id
                     LEFT JOIN departments d ON d.id = c.department_id';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR d.name LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'c.id DESC');

        return $this->render('manage/clearances', [
            'title' => 'Clearances',
            'heading' => 'Student submissions',
            'subheading' => 'Approve or reject departmental submissions',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function decideClearance(Request $request, string $id)
    {
        $this->denyUnlessAllowed('clearances');
        $clearance = Clearance::find((int) $id);
        if (!$clearance) {
            redirect('/manage/clearances');
        }
        $data = $request->getBody();
        $approve = ($data['decision'] ?? '') === 'approve';

        WorkflowService::decideClearance($clearance, $approve, (string) ($data['remarks'] ?? ''), $this->admin()->id);
        session()->setFlash('success', 'Clearance ' . ($approve ? 'approved' : 'rejected') . '.');
        redirect('/manage/clearances');
    }

    /* ------------------------------------------------ step 3 list */

    public function payments()
    {
        $this->denyUnlessAllowed('payments.view');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');

        $sql = 'SELECT p.*, u.first_name, u.last_name, u.username FROM payments p LEFT JOIN users u ON u.id = p.user_id';
        $countSql = 'SELECT COUNT(*) AS c FROM payments p LEFT JOIN users u ON u.id = p.user_id';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR p.payment_number LIKE ? OR p.reference LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'p.id DESC');

        // Students who do not yet have a confirmed payment — these are the ones
        // the office can record a payment for.
        $students = db()->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.username
             FROM users u
             WHERE u.account_type = 'student'
               AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.user_id = u.id AND p.status = ?)
             ORDER BY u.first_name, u.last_name",
            [Payment::STATUS_CONFIRMED]
        );

        return $this->render('manage/payments', [
            'title' => 'Payments',
            'heading' => 'Payments',
            'subheading' => 'Record and confirm SIWES logbook payments',
            'actions' => $this->admin()->can('payments.confirm')
                ? '<button type="button" onclick="acuOpenDrawer(\'acuDrawerPayment\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Record payment</button>'
                : '',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'canConfirm' => $this->admin()->can('payments.confirm'),
            'students' => $students,
            'fee' => WorkflowService::paymentAmount(),
        ]);
    }

    /**
     * The office records a payment the student has made (online or over the
     * counter) and presents a receipt for.
     */
    public function recordPayment(Request $request)
    {
        $this->denyUnlessAllowed('payments.confirm');
        $data = $request->getBody();

        $userId = (int) ($data['user_id'] ?? 0);
        $user = User::find($userId);
        if (!$user || $user->account_type !== 'student') {
            throw new ValidationException(['user_id' => ['Select a student.']]);
        }
        if (WorkflowService::hasConfirmedPayment($user->id)) {
            throw new ValidationException(['user_id' => ['This student already has a confirmed payment.']]);
        }

        $amount = (float) ($data['amount'] ?? 0);
        $reference = trim((string) ($data['reference'] ?? ''));
        $receipt = trim((string) ($data['receipt_no'] ?? ''));

        if ($amount <= 0) {
            throw new ValidationException(['amount' => ['Enter the amount received.']]);
        }
        if ($reference === '' && $receipt === '') {
            throw new ValidationException(['reference' => ['Enter the receipt or transfer reference.']]);
        }

        $payment = WorkflowService::recordConfirmedPayment(
            $user,
            $this->admin()->id,
            $amount,
            $reference !== '' ? $reference : $receipt
        );
        if ($payment && $receipt !== '') {
            db()->query('UPDATE payments SET receipt_no = ? WHERE id = ?', [$receipt, (int) $payment->id]);
        }
        if ($payment && \app\models\PaymentSetting::get('auto_issue_receipt', '1') === '1') {
            \app\models\PaymentReceipt::issueFor($payment, $this->admin()->id);
        }

        ActivityLog::log(
            'payment.recorded',
            'Payment recorded for ' . $user->fullName() . ' by ' . $this->admin()->name,
            'payment',
            $payment?->id ?? 0
        );
        session()->setFlash('success', 'Payment recorded for ' . $user->fullName() . '.');
        redirect('/manage/payments');
    }

    public function confirmPayment(Request $request, string $id)
    {
        $this->denyUnlessAllowed('payments.confirm');
        $payment = Payment::find((int) $id);
        if (!$payment) {
            redirect('/manage/payments');
        }
        $data = $request->getBody();
        $confirmed = ($data['decision'] ?? '') === 'confirm';

        WorkflowService::confirmPayment($payment, $this->admin()->id, $confirmed, (string) ($data['note'] ?? ''));
        if ($confirmed && \app\models\PaymentSetting::get('auto_issue_receipt', '1') === '1') {
            \app\models\PaymentReceipt::issueFor($payment, $this->admin()->id);
        }
        session()->setFlash('success', 'Payment marked as ' . ($confirmed ? 'confirmed' : 'rejected') . '.');
        redirect('/manage/payments');
    }

    /* ------------------------------------------------ step 4 list */

    /** The general document library (everything students can download). */
    public function documents()
    {
        $this->denyUnlessAllowed('documents');

        $rows = \app\models\DocumentLibrary::listAll();
        $targets = [];
        try {
            foreach (db()->fetchAll('SELECT document_id, kind_code FROM document_library_targets') as $t) {
                $targets[(int) $t['document_id']][] = (string) $t['kind_code'];
            }
        } catch (\Throwable $e) {
            $targets = [];
        }

        return $this->render('manage/documents', [
            'title' => 'Documents',
            'heading' => 'Documents',
            'subheading' => 'Every downloadable document — general or per programme',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerDoc\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Upload document</button>',
            'rows' => $rows,
            'targets' => $targets,
            'kinds' => ProgramKind::active(),
            'categories' => \app\models\DocumentLibrary::CATEGORIES,
        ]);
    }

    /** Upload a document and assign it to a programme (or all students). */
    public function storeDocument(Request $request)
    {
        $this->denyUnlessAllowed('documents');
        $result = \app\services\DocumentLibraryService::create(
            $request->getBody(),
            $_FILES['document'] ?? null,
            $this->admin()->id
        );
        session()->setFlash(
            ($result['ok'] ?? false) ? 'success' : 'error',
            ($result['ok'] ?? false) ? 'Document uploaded to the library.' : (string) ($result['error'] ?? 'Upload failed.')
        );
        redirect('/manage/documents');
    }

    /** Change who a library document is assigned to. */
    public function updateDocument(Request $request, string $id)
    {
        $this->denyUnlessAllowed('documents');
        $doc = \app\models\DocumentLibrary::findByUuid($id);
        if (!$doc) {
            session()->setFlash('error', 'Document not found.');
            redirect('/manage/documents');
        }
        $result = \app\services\DocumentLibraryService::update($doc, $request->getBody());
        session()->setFlash(
            ($result['ok'] ?? false) ? 'success' : 'error',
            ($result['ok'] ?? false) ? 'Assignments updated.' : (string) ($result['error'] ?? 'Update failed.')
        );
        redirect('/manage/documents');
    }

    public function deleteDocument(Request $request, string $id)
    {
        $this->denyUnlessAllowed('documents');
        $doc = \app\models\DocumentLibrary::findByUuid($id);
        if ($doc) {
            \app\services\DocumentLibraryService::delete($doc);
            session()->setFlash('success', 'Document deleted.');
        }
        redirect('/manage/documents');
    }

    /** Admin preview/download of a library document. */
    public function viewDocument(Request $request, string $uuid)
    {
        $this->denyUnlessAllowed('documents');
        $doc = \app\models\DocumentLibrary::findByUuid($uuid);
        if (!$doc || !\app\services\DocumentLibraryService::stream($doc, (string) ($_GET['download'] ?? '') === '1')) {
            session()->setFlash('error', 'Document not found.');
            redirect('/manage/documents');
        }
    }

    /* ------------------------------------------------ step 5 list */

    public function placements()
    {
        $this->denyUnlessAllowed('placements');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $departmentId = (int) ($_GET['department'] ?? 0);
        $company = trim((string) ($_GET['company'] ?? ''));

        // The office list is driven by accepted acceptance letters: every student
        // who uploaded a letter the industry signed off on has a real placement.
        $sql = "SELECT al.id AS letter_id, al.organisation_name, al.letter_date AS accepted_on,
                       al.status AS letter_status, al.file_path, al.original_name,
                       u.id AS user_id, u.first_name, u.last_name, u.middle_name, u.username,
                       d.name AS department, d.id AS department_id,
                       pg.type AS programme,
                       p.id AS placement_id, p.status AS placement_status,
                       p.supervisor_name, p.supervisor_email, p.supervisor_phone,
                       p.start_date, p.end_date, p.company_address
                FROM acceptance_letters al
                INNER JOIN users u ON u.id = al.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                LEFT JOIN programs pg ON pg.id = u.program_id
                LEFT JOIN placements p ON p.user_id = al.user_id";

        $where = ["al.status = 'approved'"];
        $params = [];
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR al.organisation_name LIKE ?)';
            array_push($params, $term, $term, $term, $term);
        }
        if ($departmentId > 0) {
            $where[] = 'u.department_id = ?';
            $params[] = $departmentId;
        }
        if ($company !== '') {
            $where[] = 'al.organisation_name = ?';
            $params[] = $company;
        }
        if ($status !== '') {
            // Filter on the placement record's own status.
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        $sql .= ' WHERE ' . implode(' AND ', $where);
        $countSql = 'SELECT COUNT(*) AS c
                     FROM acceptance_letters al
                     INNER JOIN users u ON u.id = al.user_id
                     LEFT JOIN programs pg ON pg.id = u.program_id
                     LEFT JOIN placements p ON p.user_id = al.user_id
                     WHERE ' . implode(' AND ', $where);

        $pager = paginate($sql, $params, $countSql, $params, 15, 'al.id DESC');

        $companies = db()->fetchAll(
            "SELECT DISTINCT organisation_name FROM acceptance_letters
             WHERE status = 'approved' AND organisation_name <> ''
             ORDER BY organisation_name"
        );

        return $this->render('manage/placements', [
            'title' => 'Placements',
            'heading' => 'Placements',
            'subheading' => 'Students whose acceptance letter the industry accepted',
            'actions' => '<a href="/manage/placements/export?' . e(http_build_query($_GET)) . '" class="rounded-xl border border-line bg-white px-4 py-2.5 text-[12.5px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">Export CSV</a>',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'department' => $departmentId,
            'company' => $company,
            'departments' => Department::active(),
            'companies' => array_column($companies, 'organisation_name'),
        ]);
    }

    /** CSV export of the placement list, honouring the same filters as the table. */
    public function exportPlacements()
    {
        $this->denyUnlessAllowed('placements');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $departmentId = (int) ($_GET['department'] ?? 0);
        $company = trim((string) ($_GET['company'] ?? ''));

        $sql = "SELECT al.organisation_name, al.letter_date AS accepted_on,
                       u.first_name, u.last_name, u.middle_name, u.username,
                       d.name AS department, pg.type AS programme,
                       p.status AS placement_status, p.supervisor_name, p.supervisor_email,
                       p.supervisor_phone, p.start_date, p.end_date, p.company_address
                FROM acceptance_letters al
                INNER JOIN users u ON u.id = al.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                LEFT JOIN programs pg ON pg.id = u.program_id
                LEFT JOIN placements p ON p.user_id = al.user_id";
        $where = ["al.status = 'approved'"];
        $params = [];
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR al.organisation_name LIKE ?)';
            array_push($params, $term, $term, $term, $term);
        }
        if ($departmentId > 0) {
            $where[] = 'u.department_id = ?';
            $params[] = $departmentId;
        }
        if ($company !== '') {
            $where[] = 'al.organisation_name = ?';
            $params[] = $company;
        }
        if ($status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        $sql .= ' WHERE ' . implode(' AND ', $where) . ' ORDER BY al.id DESC';

        $rows = db()->fetchAll($sql, $params);
        $records = [];
        foreach ($rows as $i => $r) {
            $name = trim(implode(' ', array_filter([
                (string) ($r['last_name'] ?? ''),
                (string) ($r['first_name'] ?? ''),
                (string) ($r['middle_name'] ?? ''),
            ])));
            $records[] = [
                $i + 1,
                $name,
                (string) ($r['username'] ?? ''),
                (string) ($r['department'] ?? ''),
                (string) ($r['programme'] ?? 'SIWES'),
                (string) ($r['organisation_name'] ?? ''),
                (string) ($r['company_address'] ?? ''),
                (string) ($r['supervisor_name'] ?? ''),
                (string) ($r['supervisor_email'] ?? ''),
                (string) ($r['supervisor_phone'] ?? ''),
                (string) ($r['start_date'] ?? ''),
                (string) ($r['end_date'] ?? ''),
                (string) ($r['placement_status'] ?? 'no placement recorded'),
                (string) ($r['accepted_on'] ?? ''),
            ];
        }

        ActivityLog::log('placements.export', count($records) . ' placement row(s) exported', 'placement', 0);
        \core\CSV::download([
            'S/N', 'Student name', 'Matric', 'Department', 'Programme', 'Organisation',
            'Organisation address', 'Industry supervisor', 'Supervisor email', 'Supervisor phone',
            'Start date', 'End date', 'Placement status', 'Acceptance letter date',
        ], $records, 'placements-' . date('Ymd-His') . '.csv');
    }

    public function updatePlacement(Request $request, string $id)
    {
        $this->denyUnlessAllowed('placements');
        $placement = Placement::find((int) $id);
        if (!$placement) {
            redirect('/manage/placements');
        }
        $status = (string) ($request->getBody()['status'] ?? '');
        if (!array_key_exists($status, Placement::statuses())) {
            throw new ValidationException(['status' => ['Choose a valid status.']]);
        }

        $placement->status = $status;
        if ($status === Placement::STATUS_APPROVED) {
            $placement->approved_by = $this->admin()->id;
            $placement->approved_at = date('Y-m-d H:i:s');
        }
        $placement->save();

        ActivityLog::log('placement.' . $status, 'Placement #' . $placement->id . ' set to ' . $status, 'placement', $placement->id);
        session()->setFlash('success', 'Placement updated.');
        redirect('/manage/placements');
    }

    /* ------------------------------------------------ step 6 list */

    public function visits()
    {
        $this->denyUnlessAllowed('visits');
        $pager = paginate(
            'SELECT v.*, u.first_name, u.last_name, u.username, p.company_name
             FROM visits v
             LEFT JOIN users u ON u.id = v.user_id
             LEFT JOIN placements p ON p.id = v.placement_id',
            [],
            'SELECT COUNT(*) AS c FROM visits v',
            [],
            15,
            'v.id DESC'
        );
        $logs = db()->fetchAll(
            'SELECT m.*, u.first_name, u.last_name, u.username
             FROM monitoring_logs m
             LEFT JOIN users u ON u.id = m.user_id
             ORDER BY m.id DESC LIMIT 40'
        );

        return $this->render('manage/visits', [
            'title' => 'Visits',
            'heading' => 'Industrial visits',
            'subheading' => 'Record and review monitoring visits to placements',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerVisit\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Record a visit</button>',
            'visits' => $pager['rows'],
            'pager' => $pager,
            'logs' => $logs,
            'placements' => db()->fetchAll(
                'SELECT p.id, p.company_name, p.user_id, u.first_name, u.last_name, u.username
                 FROM placements p LEFT JOIN users u ON u.id = p.user_id
                 WHERE p.status IN (?, ?) ORDER BY p.id DESC',
                [Placement::STATUS_APPROVED, Placement::STATUS_ACTIVE]
            ),
        ]);
    }

    /* ------------------------------------------------- logbook (separate) */

    public function logbook()
    {
        $this->denyUnlessAllowed('visits');
        $status = (string) ($_GET['status'] ?? '');
        $search = trim((string) ($_GET['q'] ?? ''));
        // Empty programme means "all programmes"; anything else is upper-cased for matching.
        $programme = strtoupper(trim((string) ($_GET['programme'] ?? '')));

        $sql = "SELECT m.*, u.first_name, u.last_name, u.username,
                       COALESCE(pg.type, 'SIWES') AS programme
                FROM monitoring_logs m
                LEFT JOIN users u ON u.id = m.user_id
                LEFT JOIN programs pg ON pg.id = u.program_id";
        $where = [];
        $params = [];
        if (in_array($status, ['pending', 'approved'], true)) {
            $where[] = 'm.status = ?';
            $params[] = $status;
        }
        if ($programme !== '') {
            $where[] = "UPPER(COALESCE(pg.type, 'SIWES')) = ?";
            $params[] = $programme;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR m.content LIKE ?)';
            array_push($params, $term, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $countSql = "SELECT COUNT(*) AS c
                     FROM monitoring_logs m
                     LEFT JOIN users u ON u.id = m.user_id
                     LEFT JOIN programs pg ON pg.id = u.program_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

        // Rows per page comes from the footer select; keep it to sensible options.
        $perPage = (int) ($_GET['per_page'] ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $pager = paginate($sql, $params, $countSql, $params, $perPage, 'm.id DESC');

        return $this->render('manage/logbook', [
            'title' => 'Logbook',
            'heading' => 'Logbook',
            'subheading' => 'Every weekly entry students have submitted',
            'logs' => $pager['rows'],
            'pager' => $pager,
            'perPage' => $perPage,
            'statusFilter' => in_array($status, ['pending', 'approved'], true) ? $status : '',
            'search' => $search,
            'programme' => $programme,
            'programmes' => \app\services\ProgrammeSettings::programmes(),
        ]);
    }

    /** Approve or return one student logbook entry. */
    public function reviewLogbook(Request $request, string $id)
    {
        $this->denyUnlessAllowed('visits');
        $log = MonitoringLog::find((int) $id);
        if (!$log) {
            session()->setFlash('error', 'Logbook entry not found.');
            redirect('/manage/logbook');
        }

        $data = $request->getBody();
        $status = ($data['decision'] ?? '') === 'approve' ? 'approved' : 'pending';
        $log->status = $status;
        $log->supervisor_comment = trim((string) ($data['comment'] ?? '')) ?: null;
        $log->save();

        ActivityLog::log('logbook.' . $status, 'Logbook entry #' . $log->id . ' marked ' . $status, 'logbook', (int) $log->id);
        session()->setFlash('success', 'Logbook entry ' . ($status === 'approved' ? 'approved' : 'returned for correction') . '.');
        $back = (string) ($data['return_to'] ?? '');
        redirect(str_starts_with($back, '/manage/logbook') ? $back : '/manage/logbook');
    }

    /** View the signed scan of a logbook entry (admin). */
    public function logbookScan(Request $request, string $id)
    {
        $this->denyUnlessAllowed('visits');
        $log = MonitoringLog::find((int) $id);
        $path = $log && $log->hasAttachment()
            ? \core\Application::$ROOT_DIR . '/' . ltrim((string) $log->attachment_path, '/')
            : null;
        if ($path === null || !is_file($path)) {
            session()->setFlash('error', 'No signed scan for that entry.');
            redirect('/manage/logbook');
        }
        header('Content-Type: ' . ($log->attachment_mime ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename((string) $log->attachment_name) . '"');
        readfile($path);
        exit;
    }

    public function saveVisit(Request $request)
    {
        $this->denyUnlessAllowed('visits');
        $data = $request->getBody();
        $placement = Placement::find((int) ($data['placement_id'] ?? 0));
        if (!$placement) {
            throw new ValidationException(['placement_id' => ['Select a placement.']]);
        }

        $visit = new Visit();
        $visit->placement_id = $placement->id;
        $visit->user_id = $placement->user_id;
        $visit->officer_id = $this->admin()->id;
        $visit->visit_date = ($data['visit_date'] ?? '') ?: date('Y-m-d');
        $visit->rating = isset($data['rating']) && $data['rating'] !== '' ? (int) $data['rating'] : null;
        $visit->findings = trim((string) ($data['findings'] ?? '')) ?: null;
        $visit->recommendations = trim((string) ($data['recommendations'] ?? '')) ?: null;
        $visit->save();

        ActivityLog::log('visit.recorded', 'Visit recorded for ' . $placement->company_name, 'visit', $visit->id);
        session()->setFlash('success', 'Visit recorded.');
        redirect('/manage/visits');
    }

    /* ------------------------------------------------ step 7 list */

    public function defence()
    {
        $this->denyUnlessAllowed('defence');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');

        $sql = 'SELECT ds.*, u.first_name, u.last_name, u.username FROM defence_schedules ds LEFT JOIN users u ON u.id = ds.user_id';
        $countSql = 'SELECT COUNT(*) AS c FROM defence_schedules ds LEFT JOIN users u ON u.id = ds.user_id';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'ds.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR ds.panel LIKE ? OR ds.venue LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'ds.id DESC');

        return $this->render('manage/defence', [
            'title' => 'Defence',
            'heading' => 'Defence & assessment',
            'subheading' => 'Schedule defenders and record scores',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerDefence\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Schedule a defence</button>',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'students' => db()->fetchAll(
                "SELECT u.id, u.first_name, u.last_name, u.username FROM users u
                 WHERE u.account_type = 'student' ORDER BY u.first_name"
            ),
        ]);
    }

    public function scheduleDefence(Request $request)
    {
        $this->denyUnlessAllowed('defence');
        $data = $request->getBody();
        $user = User::find((int) ($data['user_id'] ?? 0));
        if (!$user) {
            throw new ValidationException(['user_id' => ['Select a student.']]);
        }

        $placement = WorkflowService::activePlacement($user->id);
        $schedule = new DefenceSchedule();
        $schedule->user_id = $user->id;
        $schedule->placement_id = $placement?->id;
        $schedule->panel = trim((string) ($data['panel'] ?? '')) ?: null;
        $schedule->venue = trim((string) ($data['venue'] ?? '')) ?: null;
        $schedule->defence_date = ($data['defence_date'] ?? '') ?: null;
        $schedule->defence_time = trim((string) ($data['defence_time'] ?? '')) ?: null;
        $schedule->status = DefenceSchedule::STATUS_SCHEDULED;
        $schedule->save();

        session()->setFlash('success', 'Defence scheduled.');
        redirect('/manage/defence');
    }

    public function scoreDefence(Request $request, string $id)
    {
        $this->denyUnlessAllowed('defence');
        $schedule = DefenceSchedule::find((int) $id);
        if (!$schedule) {
            redirect('/manage/defence');
        }
        $data = $request->getBody();
        $score = isset($data['score']) && $data['score'] !== '' ? (float) $data['score'] : null;

        if ($score !== null && ($score < 0 || $score > 100)) {
            throw new ValidationException(['score' => ['Score must be between 0 and 100.']]);
        }

        $schedule->score = $score;
        $schedule->grade = DefenceSchedule::gradeFor($score);
        $schedule->remarks = trim((string) ($data['remarks'] ?? '')) ?: null;
        $schedule->status = $score === null ? DefenceSchedule::STATUS_HELD : DefenceSchedule::STATUS_ASSESSED;
        $schedule->save();

        ActivityLog::log('defence.assessed', 'Defence #' . $schedule->id . ' scored ' . ($score ?? 'â€”'), 'defence', $schedule->id);
        session()->setFlash('success', 'Defence score saved.');
        redirect('/manage/defence');
    }

    /* ------------------------------------------------ step 8 list */

    public function reports()
    {
        $this->denyUnlessAllowed('reports');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');

        $sql = 'SELECT r.*, u.first_name, u.last_name, u.username FROM reports r LEFT JOIN users u ON u.id = r.user_id';
        $countSql = 'SELECT COUNT(*) AS c FROM reports r LEFT JOIN users u ON u.id = r.user_id';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(r.title LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ?)';
            array_push($params, $term, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'r.id DESC');

        return $this->render('manage/reports', [
            'title' => 'Reports',
            'heading' => 'Reports',
            'subheading' => 'Review and accept submitted reports',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function reviewReport(Request $request, string $id)
    {
        $this->denyUnlessAllowed('reports');
        $report = Report::find((int) $id);
        if (!$report) {
            redirect('/manage/reports');
        }
        $data = $request->getBody();
        $status = (string) ($data['status'] ?? Report::STATUS_REVIEWED);
        if (!array_key_exists($status, Report::statuses())) {
            throw new ValidationException(['status' => ['Choose a valid status.']]);
        }

        $report->status = $status;
        $report->reviewed_by = $this->admin()->id;
        $report->review_note = trim((string) ($data['review_note'] ?? '')) ?: null;
        $report->save();

        ActivityLog::log('report.reviewed', 'Report #' . $report->id . ' marked ' . $status, 'report', $report->id);
        session()->setFlash('success', 'Report updated.');
        redirect('/manage/reports');
    }

    /* ------------------------------------------------ administration */
    public function support()
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $priority = (string) ($_GET['priority'] ?? '');

        $sql = 'SELECT s.*, u.first_name, u.last_name, u.username
                FROM support_tickets s LEFT JOIN users u ON u.id = s.user_id';
        $countSql = 'SELECT COUNT(*) AS c FROM support_tickets s LEFT JOIN users u ON u.id = s.user_id';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        if ($priority !== '') {
            $where[] = 's.priority = ?';
            $params[] = $priority;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(s.category LIKE ? OR s.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, "CASE WHEN s.priority = 'urgent' THEN 0 ELSE 1 END, s.id DESC");

        $ids = array_column($pager['rows'], 'id');
        $latest = \app\models\SupportMessage::latestByTicket($ids);
        $counts = \app\models\SupportMessage::countByTicket($ids);

        return $this->render('manage/support', [
            'title' => 'Support',
            'heading' => 'Student support',
            'subheading' => 'Issues raised from the student portal',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'latest' => $latest,
            'replyCounts' => $counts,
        ]);
    }

    /** One ticket as a conversation the office can answer. */
    public function supportTicket(Request $request, string $uuid)
    {
        $ticket = \app\models\SupportTicket::findByUuid($uuid);
        if (!$ticket) {
            session()->setFlash('error', 'Ticket not found.');
            redirect('/manage/support');
        }

        return $this->render('manage/support-thread', [
            'title' => 'Ticket #' . $ticket->id,
            'heading' => $ticket->category ?: 'Issue',
            'subheading' => 'Ticket #' . $ticket->id . ' · ' . ucfirst((string) $ticket->status),
            'ticket' => $ticket,
            'student' => $ticket->student(),
            'messages' => $ticket->messages(),
        ]);
    }

    public function resolveSupport(Request $request, string $uuid)
    {
        $ticket = \app\models\SupportTicket::findByUuid($uuid);
        if (!$ticket) {
            redirect('/manage/support');
        }
        $data = $request->getBody();
        $status = (string) ($data['status'] ?? \app\models\SupportTicket::STATUS_OPEN);
        if (!array_key_exists($status, \app\models\SupportTicket::statuses())) {
            throw new ValidationException(['status' => ['Choose a valid status.']]);
        }

        $ticket->status = $status;
        $ticket->response = trim((string) ($data['response'] ?? '')) ?: null;
        $ticket->handled_by = $this->admin()->id;
        $ticket->save();

        ActivityLog::log('support.updated', 'Ticket #' . $ticket->id . ' marked ' . $status, 'support', $ticket->id);
        session()->setFlash('success', 'Ticket updated.');
        redirect('/manage/support/' . $ticket->uuid);
    }

    /** Office reply in the conversation, with an optional attachment. */
    public function replySupport(Request $request, string $uuid)
    {
        $ticket = \app\models\SupportTicket::findByUuid($uuid);
        if (!$ticket) {
            session()->setFlash('error', 'Ticket not found.');
            redirect('/manage/support');
        }

        $data = $request->getBody();
        $body = trim((string) ($data['message'] ?? ''));
        $status = (string) ($data['status'] ?? '');
        $resolve = !empty($data['resolve']);

        $file = $_FILES['attachment'] ?? null;
        $stored = \app\services\SupportAttachment::present($file)
            ? \app\services\SupportAttachment::store((int) $this->admin()->id, $file)
            : null;

        if ($body === '' && !$stored) {
            throw new ValidationException(['message' => ['Write a reply or attach a file.']]);
        }
        if (\app\services\SupportAttachment::present($file) && !$stored) {
            throw new ValidationException(['attachment' => [\app\services\SupportAttachment::rejectionReason($file)]]);
        }

        $message = new \app\models\SupportMessage();
        $message->ticket_id = $ticket->id;
        $message->author_type = \app\models\SupportMessage::AUTHOR_ADMIN;
        $message->author_id = $this->admin()->id;
        $message->author_name = (string) $this->admin()->name;
        $message->body = $body !== '' ? $body : null;
        if ($stored) {
            $message->attachment_path = $stored['path'];
            $message->attachment_name = $stored['name'];
            $message->attachment_mime = $stored['mime'];
            $message->attachment_size = $stored['size'];
        }
        $message->save();

        $ticket->handled_by = $this->admin()->id;
        $ticket->response = $body !== '' ? $body : $ticket->response;
        $ticket->save();

        if ($resolve) {
            db()->query('UPDATE support_tickets SET status = ? WHERE id = ?', [\app\models\SupportTicket::STATUS_RESOLVED, $ticket->id]);
        } elseif ($status !== '' && array_key_exists($status, \app\models\SupportTicket::statuses())) {
            db()->query('UPDATE support_tickets SET status = ? WHERE id = ?', [$status, $ticket->id]);
        }
        $ticket->touchByOffice();

        ActivityLog::log('support.replied', 'Office replied on ticket #' . $ticket->id, 'support', $ticket->id);
        session()->setFlash('success', 'Reply sent to ' . ($ticket->student()?->fullName() ?? 'the student') . '.');
        redirect('/manage/support/' . $ticket->uuid);
    }

    /** Stream a ticket attachment for the office. */
    public function supportAttachment(Request $request, string $messageId)
    {
        $row = db()->fetchOne('SELECT * FROM support_messages WHERE id = ? LIMIT 1', [(int) $messageId]);
        if (!$row || empty($row['attachment_path'])) {
            session()->setFlash('error', 'Attachment not found.');
            redirect('/manage/support');
        }

        $full = \core\Application::$ROOT_DIR . '/' . ltrim((string) $row['attachment_path'], '/');
        if (!is_file($full)) {
            session()->setFlash('error', 'The uploaded file is missing.');
            redirect('/manage/support/' . (int) $row['ticket_id']);
        }

        $mime = (string) ($row['attachment_mime'] ?: 'application/octet-stream');
        $inline = empty($_GET['download']) && \app\services\SupportAttachment::isPreviewable($mime);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . basename((string) ($row['attachment_name'] ?: 'attachment')) . '"');
        header('Content-Length: ' . (string) filesize($full));
        header('X-Content-Type-Options: nosniff');
        readfile($full);
        exit;
    }

    /* ------------------------------------------------ announcements */

    public function announcements()
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $audience = (string) ($_GET['audience'] ?? '');

        $sql = 'SELECT a.*, ad.name AS author FROM announcements a LEFT JOIN admins ad ON ad.id = a.author_id';
        $countSql = 'SELECT COUNT(*) AS c FROM announcements a LEFT JOIN admins ad ON ad.id = a.author_id';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($audience !== '') {
            $where[] = 'a.audience = ?';
            $params[] = $audience;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(a.title LIKE ? OR a.body LIKE ? OR ad.name LIKE ?)';
            array_push($params, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'a.pinned DESC, a.id DESC');

        return $this->render('manage/announcements', [
            'title' => 'Announcements',
            'heading' => 'Announcements',
            'subheading' => 'Notices shown on the student portal',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerAnnouncement\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ New announcement</button>',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'audience' => $audience,
        ]);
    }

    public function saveAnnouncement(Request $request)
    {
        $data = $request->getBody();
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new ValidationException(['title' => ['Give the announcement a title.']]);
        }

        $audience = (string) ($data['audience'] ?? 'students');
        if (!array_key_exists($audience, \app\models\Announcement::audiences())) {
            $audience = 'students';
        }
        $priority = (string) ($data['priority'] ?? 'normal');
        if (!array_key_exists($priority, \app\models\Announcement::priorities())) {
            $priority = 'normal';
        }
        $status = (string) ($data['status'] ?? \app\models\Announcement::STATUS_PUBLISHED);
        if (!array_key_exists($status, \app\models\Announcement::statuses())) {
            $status = \app\models\Announcement::STATUS_PUBLISHED;
        }

        $expires = trim((string) ($data['expires_at'] ?? ''));
        $expires = preg_match('/^\d{4}-\d{2}-\d{2}$/', $expires) ? $expires : null;

        $announcement = new \app\models\Announcement();
        $announcement->title = $title;
        $announcement->body = trim((string) ($data['body'] ?? '')) ?: null;
        $announcement->audience = $audience;
        $announcement->priority = $priority;
        $announcement->pinned = !empty($data['pinned']) ? 1 : 0;
        $announcement->status = $status;
        $announcement->author_id = $this->admin()->id;
        $announcement->published_at = $status === \app\models\Announcement::STATUS_PUBLISHED ? date('Y-m-d H:i:s') : null;
        $announcement->expires_at = $expires;
        $announcement->save();

        ActivityLog::log('announcement.published', 'Announcement "' . $title . '" saved', 'announcement', $announcement->id);
        session()->setFlash('success', 'Announcement saved.');
        redirect('/manage/announcements');
    }

    public function deleteAnnouncement(Request $request, string $id)
    {
        db()->query('DELETE FROM announcements WHERE id = ?', [(int) $id]);
        session()->setFlash('success', 'Announcement deleted.');
        redirect('/manage/announcements');
    }

    public function students()
    {
        $this->denyUnlessAllowed('users');
        $search = trim((string) ($_GET['q'] ?? ''));
        $deptFilter = (int) ($_GET['department'] ?? 0);
        $sessionFilter = trim((string) ($_GET['session'] ?? ''));

        // A student may have several session records, so aggregate the names
        // into one column instead of duplicating the student row.
        $sql = 'SELECT u.*, d.name AS department_name, d.code AS department_code,
                       f.name AS faculty_name, p.level AS program_level,
                       COALESCE(p.type, \'SIWES\') AS programme_type,
                       pay.status AS payment_status, pay.amount AS payment_amount,
                       (SELECT COUNT(*) FROM student_sessions ss2 WHERE ss2.user_id = u.id) AS session_count
                FROM users u
                LEFT JOIN departments d ON d.id = u.department_id
                LEFT JOIN faculties f ON f.id = d.faculty_id
                LEFT JOIN programs p ON p.id = u.program_id
                LEFT JOIN payments pay ON pay.id = (
                    SELECT id FROM payments WHERE user_id = u.id ORDER BY id DESC LIMIT 1
                )
                WHERE u.account_type = ?';
        $params = ['student'];

        if ($search !== '') {
            $sql .= ' AND (u.first_name LIKE ? OR u.middle_name LIKE ? OR u.last_name LIKE ?
                      OR u.email LIKE ? OR u.username LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if ($deptFilter > 0) {
            $sql .= ' AND u.department_id = ?';
            $params[] = $deptFilter;
        }
        if ($sessionFilter !== '') {
            $sql .= ' AND EXISTS (SELECT 1 FROM student_sessions ssf
                                  JOIN academic_sessions sf ON sf.id = ssf.session_id
                                  WHERE ssf.user_id = u.id AND sf.name = ?)';
            $params[] = $sessionFilter;
        }

        $countSql = 'SELECT COUNT(*) AS c FROM users u WHERE u.account_type = ?';
        $countParams = ['student'];
        if ($search !== '') {
            $countSql .= ' AND (u.first_name LIKE ? OR u.middle_name LIKE ? OR u.last_name LIKE ?
                           OR u.email LIKE ? OR u.username LIKE ?)';
            $term = '%' . $search . '%';
            array_push($countParams, $term, $term, $term, $term, $term);
        }
        if ($deptFilter > 0) {
            $countSql .= ' AND u.department_id = ?';
            $countParams[] = $deptFilter;
        }
        if ($sessionFilter !== '') {
            $countSql .= ' AND EXISTS (SELECT 1 FROM student_sessions ssf
                                       JOIN academic_sessions sf ON sf.id = ssf.session_id
                                       WHERE ssf.user_id = u.id AND sf.name = ?)';
            $countParams[] = $sessionFilter;
        }

        $pager = paginate($sql, $params, $countSql, $countParams, 15, 'u.id DESC');

        // Attach each student's session records (portable across MySQL/SQLite).
        foreach ($pager['rows'] as $i => $row) {
            $pager['rows'][$i]['sessions'] = \app\models\StudentSession::forUser((int) $row['id']);
        }

        return $this->render('manage/students', [
            'title' => 'Students',
            'heading' => 'Student records',
            'subheading' => 'All registered SIWES students',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'deptFilter' => $deptFilter,
            'sessionFilter' => $sessionFilter,
            'departments' => \app\models\Department::active(),
            'faculties' => Faculty::active(),
            'levels' => ['100', '200', '300', '400', '500', '600'],
            'import' => StudentImportService::profile(),
            'importColumns' => StudentImportService::COLUMN_HELP,
            'sessions' => \app\models\AcademicSession::allSessions(),
            'currentSession' => \app\models\AcademicSession::currentName(),
            'programmes' => \app\services\ProgrammeSettings::programmes(),
        ]);
    }

    /**
     * Find the `programs` row for a department + level + programme type,
     * creating it when the type has no row for that combination yet.
     *
     * @return int|null program id, or null when the department is invalid
     */
    private function resolveProgramId(int $deptId, string $level, string $programme, ?string $sessionName = null): ?int
    {
        if ($deptId <= 0 || $level === '') {
            return null;
        }
        $programme = \app\services\ProgrammeSettings::normalize($programme);

        $row = db()->fetchOne(
            'SELECT id FROM programs WHERE department_id = ? AND level = ? AND UPPER(type) = ? LIMIT 1',
            [$deptId, $level, $programme]
        );
        if ($row) {
            if ((int) ($row['status'] ?? 1) !== 1) {
                db()->query('UPDATE programs SET status = 1, updated_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $row['id']]);
            }
            return (int) $row['id'];
        }

        $duration = 6;
        if ($programme !== \app\services\ProgrammeSettings::DEFAULT_CODE) {
            $kind = \app\models\ProgramKind::findByCode($programme);
            if (!$kind) {
                return null;
            }
            $duration = max(1, (int) $kind['duration_months']);
        }

        $model = new \app\models\Program();
        $model->department_id = $deptId;
        $model->level = $level;
        $model->type = $programme;
        $model->duration_months = $duration;
        $model->session = $sessionName ?: \app\models\AcademicSession::currentName();
        $model->status = 1;
        $model->save();

        return (int) $model->id;
    }

    /** Single-student create from the drawer. */
    public function saveStudent(Request $request)    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();

        $first  = trim((string) ($data['first_name'] ?? ''));
        $middle = trim((string) ($data['middle_name'] ?? ''));
        $last   = trim((string) ($data['last_name'] ?? ''));
        $matric = trim((string) ($data['matric_no'] ?? ''));
        $email  = strtolower(trim((string) ($data['email'] ?? '')));
        $deptId = (int) ($data['department_id'] ?? 0);
        $level  = trim((string) ($data['level'] ?? ''));
        $phone  = trim((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $paid = !empty($data['paid']);
        $paidAmount = (float) ($data['paid_amount'] ?? 0);
        $sessionName = trim((string) ($data['session'] ?? ''));
        if ($sessionName === '') {
            $sessionName = \app\models\AcademicSession::currentName();
        }

        $errors = [];
        if ($first === '') {
            $errors['first_name'][] = 'First name is required.';
        }
        if ($last === '') {
            $errors['last_name'][] = 'Last name is required.';
        }
        if ($matric === '') {
            $errors['matric_no'][] = 'Matric number is required.';
        } elseif (User::findOne(['username' => $matric])) {
            $errors['matric_no'][] = 'This matric number is already registered.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'][] = 'Enter a valid email address, or leave it blank.';
        } elseif ($email !== '' && User::findOne(['email' => $email])) {
            $errors['email'][] = 'An account with this email already exists.';
        }
        if ($deptId <= 0) {
            $errors['department_id'][] = 'Select a department.';
        }
        if ($level === '') {
            $errors['level'][] = 'Select a level.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors['password'][] = 'Password must be at least 8 characters.';
        }
        if (!\app\models\AcademicSession::exists($sessionName)) {
            $errors['session'][] = 'Choose a valid academic session.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $dept = \app\models\Department::findOne(['id' => $deptId]);
        $programme = \app\services\ProgrammeSettings::normalize((string) ($data['programme'] ?? \app\services\ProgrammeSettings::DEFAULT_CODE));
        $programId = null;
        if ($dept) {
            $programId = $this->resolveProgramId($deptId, $level, $programme, $sessionName);
        }

        $user = new User();
        $user->account_type = 'student';
        $user->first_name = $first;
        $user->middle_name = $middle !== '' ? $middle : null;
        $user->last_name = $last;
        $user->username = $matric;
        $user->email = $email !== '' ? $email : null;
        $user->phone = $phone !== '' ? $phone : null;
        $user->faculty = $dept ? $dept->faculty : null;
        $user->level = $level;
        $user->department_id = $deptId;
        $user->program_id = $programId ? (int) $programId : null;
        $user->status = 1;
        // Default password is the surname in lowercase.
        $user->setPassword($password !== '' ? $password : strtolower($last));
        $user->save();

        // Open this student's record for the chosen academic session.
        \app\models\StudentSession::enrol(
            (int) $user->id,
            $sessionName,
            [
                'level' => $level,
                'department_id' => $deptId,
                'program_id' => $programId ? (int) $programId : null,
            ],
            $this->admin()->id
        );

        // The office may record the logbook payment while creating the account.
        if ($paid) {
            WorkflowService::recordConfirmedPayment($user, $this->admin()->id, $paidAmount > 0 ? $paidAmount : null);
        }

        ActivityLog::log('student.created', 'Student ' . $user->fullName() . ' added for ' . $sessionName, 'student', $user->id);
        session()->setFlash('success', 'Student added for ' . $sessionName . '.' . ($paid ? ' Payment recorded as confirmed.' : ''));
        redirect('/manage/students');
    }

    /** Single-student update from the drawer. */
    public function updateStudent(Request $request, string $id)
    {
        $this->denyUnlessAllowed('users');
        $user = User::find((int) $id);
        if (!$user || $user->account_type !== 'student') {
            session()->setFlash('error', 'Student not found.');
            redirect('/manage/students');
        }

        $data = $request->getBody();
        $first  = trim((string) ($data['first_name'] ?? ''));
        $middle = trim((string) ($data['middle_name'] ?? ''));
        $last   = trim((string) ($data['last_name'] ?? ''));
        $matric = trim((string) ($data['matric_no'] ?? ''));
        $email  = strtolower(trim((string) ($data['email'] ?? '')));
        $deptId = (int) ($data['department_id'] ?? 0);
        $level  = trim((string) ($data['level'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $status = (int) ($data['status'] ?? 1) === 1 ? 1 : 0;

        $errors = [];
        if ($first === '') {
            $errors['first_name'][] = 'First name is required.';
        }
        if ($last === '') {
            $errors['last_name'][] = 'Last name is required.';
        }
        if ($matric === '') {
            $errors['matric_no'][] = 'Matric number is required.';
        }
        $dupeMatric = User::findOne(['username' => $matric]);
        if ($dupeMatric && (int) $dupeMatric->id !== (int) $user->id) {
            $errors['matric_no'][] = 'Another student already uses this matric number.';
        }
        $dupeEmail = $email !== '' ? User::findOne(['email' => $email]) : null;
        if ($dupeEmail && (int) $dupeEmail->id !== (int) $user->id) {
            $errors['email'][] = 'Another student already uses this email.';
        } else {
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'][] = 'Enter a valid email address, or leave it blank.';
            }
        }
        if ($deptId <= 0) {
            $errors['department_id'][] = 'Select a department.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors['password'][] = 'Password must be at least 8 characters.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $dept = \app\models\Department::findOne(['id' => $deptId]);
        $programme = \app\services\ProgrammeSettings::normalize((string) ($data['programme'] ?? \app\services\ProgrammeSettings::DEFAULT_CODE));
        $editSession = trim((string) ($data['session'] ?? '')) ?: \app\models\AcademicSession::currentName();
        $programId = $this->resolveProgramId($deptId, $level, $programme, $editSession);

        $user->first_name = $first;
        $user->middle_name = $middle !== '' ? $middle : null;
        $user->last_name = $last;
        $user->username = $matric;
        // A blank field clears the address; the student can set one at biodata.
        $user->email = $email !== '' ? $email : null;
        $user->phone = trim((string) ($data['phone'] ?? '')) ?: null;
        $user->faculty = $dept ? ($dept->faculty ?: $user->faculty) : $user->faculty;
        $user->level = $level !== '' ? $level : null;
        $user->department_id = $deptId;
        $user->program_id = $programId ? (int) $programId : $user->program_id;
        $user->status = $status;
        if ($password !== '') {
            $user->setPassword($password);
        }
        $user->save();

        // Correct or add this student's session record (never duplicates one).
        $sessionName = trim((string) ($data['session'] ?? ''));
        $studentSessions = \app\models\StudentSession::forUser((int) $user->id);
        if ($sessionName !== '' && \app\models\AcademicSession::exists($sessionName)) {
            if (empty($studentSessions)) {
                \app\models\StudentSession::enrol(
                    (int) $user->id,
                    $sessionName,
                    ['level' => $level, 'department_id' => $deptId, 'program_id' => $programId ? (int) $programId : null],
                    $this->admin()->id
                );
            } elseif (count($studentSessions) === 1) {
                $result = \app\models\StudentSession::changeSession((int) $studentSessions[0]['id'], $sessionName);
                if (!$result['ok']) {
                    throw new ValidationException(['session' => [$result['reason'] ?? 'Could not change the session.']]);
                }
            } elseif (!\app\models\AcademicSession::studentHasSession((int) $user->id, $sessionName)) {
                \app\models\StudentSession::enrol(
                    (int) $user->id,
                    $sessionName,
                    ['level' => $level, 'department_id' => $deptId, 'program_id' => $programId ? (int) $programId : null],
                    $this->admin()->id
                );
            }
        }

        ActivityLog::log('student.updated', 'Student ' . $user->fullName() . ' updated', 'student', $user->id);
        session()->setFlash('success', 'Student updated.');
        redirect('/manage/students');
    }

    /* ------------------------------------------------- CSV import (chunked) */

    /**
     * Download a ready-to-fill CSV template.
     *
     * Session and programme are chosen on the import form, so they are not
     * columns here. Email is deliberately omitted — the student supplies it in
     * their biodata form, and the faculty is derived from the department.
     */
    public function studentImportTemplate(Request $request)
    {
        $this->denyUnlessAllowed('users');

        $headers = ['first_name', 'last_name', 'middle_name', 'matric_no', 'department', 'level', 'paid'];
        $samples = [
            ['Chidi', 'Okonkwo', 'Okafor', 'ACU/22/SCI/0123', 'CMP', '300', 'no'],
            ['Aisha', 'Bello', '', 'ACU/22/SCI/0124', 'MTH', '400', 'yes'],
            ['Musa', 'Ibrahim', 'Abdullahi', 'ACU/22/SCI/0125', 'ACC', '300', 'yes'],
        ];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="student-import-template.csv"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fputcsv($out, $headers, ',', '"', '');
        foreach ($samples as $row) {
            fputcsv($out, $row, ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /** Step 1: accept the uploaded file, parse it and stash it in the session. */
    public function importStudents(Request $request)
    {
        $this->denyUnlessAllowed('users');

        $file = $_FILES['csv'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            session()->setFlash('error', 'Choose a CSV file to upload.');
            redirect('/manage/students');
        }
        if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
            session()->setFlash('error', 'CSV is larger than 8 MB.');
            redirect('/manage/students');
        }

        $csv = (string) file_get_contents($file['tmp_name']);
        $parsed = StudentImportService::parse($csv);

        if (empty($parsed['rows'])) {
            session()->setFlash('error', 'No data rows found in that CSV.');
            redirect('/manage/students');
        }

        // Session and programme come from the form and apply to every row — the
        // CSV no longer needs a session column.
        $defaultSession = trim((string) ($request->getBody()['session'] ?? ''));
        if ($defaultSession === '' || !\app\models\AcademicSession::exists($defaultSession)) {
            $defaultSession = \app\models\AcademicSession::currentName();
        }
        $programme = \app\services\ProgrammeSettings::normalize((string) ($request->getBody()['programme'] ?? \app\services\ProgrammeSettings::DEFAULT_CODE));

        $sessionIndex = array_search('session', $parsed['headers'], true);
        if ($sessionIndex === false) {
            $parsed['headers'][] = 'session';
            $sessionIndex = count($parsed['headers']) - 1;
        }
        foreach ($parsed['rows'] as $i => $row) {
            $parsed['rows'][$i][$sessionIndex] = $defaultSession;
        }

        StudentImportService::store([
            'headers' => $parsed['headers'],
            'rows'    => $parsed['rows'],
            'cursor'  => 0,
            'total'   => count($parsed['rows']),
            'created' => 0,
            'skipped' => 0,
            'programme' => $programme,
            'session' => $defaultSession,
            'failures' => [],
            'started' => date('Y-m-d H:i:s'),
        ]);

        redirect('/manage/students');
    }

    /** Step 2: process the next batch and report progress as JSON. */
    public function importStudentsBatch(Request $request)
    {
        $this->denyUnlessAllowed('users');
        header('Content-Type: application/json');

        $state = StudentImportService::profile();
        if (empty($state['rows'])) {
            echo json_encode(['done' => true, 'message' => 'Nothing to import.']);
            return;
        }

        $batchSize = max(1, min(500, (int) ($request->getBody()['batch'] ?? 200)));
        $lookups = StudentImportService::lookups();

        $start = (int) $state['cursor'];
        $end = min($start + $batchSize, (int) $state['total']);

        // Build the seen-map from rows already processed.
        $seen = ['matric' => [], 'email' => []];
        for ($i = 0; $i < $start; $i++) {
            $rec = StudentImportService::rowToRecord($state['headers'], $state['rows'][$i]);
            $m = trim((string) ($rec['matric_no'] ?? ''));
            $e = strtolower(trim((string) ($rec['email'] ?? '')));
            if ($m !== '') {
                $seen['matric'][$m] = $i + 1;
            }
            if ($e !== '') {
                $seen['email'][$e] = $i + 1;
            }
        }

        for ($i = $start; $i < $end; $i++) {
            $record = StudentImportService::rowToRecord($state['headers'], $state['rows'][$i]);
            $rowNo = $i + 1;

            $m = trim((string) ($record['matric_no'] ?? ''));
            $e = strtolower(trim((string) ($record['email'] ?? '')));

            // Skip rows that already exist in the database.
            $existing = ($m !== '' && User::findOne(['username' => $m]))
                || ($e !== '' && User::findOne(['email' => $e]));
            if ($existing) {
                $state['skipped']++;
                $state['failures'][] = ['row' => $rowNo, 'reason' => 'Already exists (matric or email).'];
                if ($m !== '') {
                    $seen['matric'][$m] = $rowNo;
                }
                if ($e !== '') {
                    $seen['email'][$e] = $rowNo;
                }
                continue;
            }

            $check = StudentImportService::validate($record, $lookups, $seen);
            if (!$check['ok']) {
                $state['skipped']++;
                $state['failures'][] = ['row' => $rowNo, 'reason' => implode(' ', $check['errors'])];
                if ($m !== '') {
                    $seen['matric'][$m] = $rowNo;
                }
                if ($e !== '') {
                    $seen['email'][$e] = $rowNo;
                }
                continue;
            }

            $resolved = $check['resolved'];
            // The programme is chosen once for the whole upload.
            $programme = (string) ($state['programme'] ?? \app\services\ProgrammeSettings::DEFAULT_CODE);
            $programId = $this->resolveProgramId(
                (int) $resolved['department_id'],
                (string) $resolved['level'],
                $programme,
                (string) ($resolved['session'] ?? '')
            );
            $resolved['program_id'] = $programId;
            try {
                $user = new User();
                $user->account_type = 'student';
                $user->first_name = $resolved['first_name'];
                $user->middle_name = $resolved['middle_name'];
                $user->last_name = $resolved['last_name'];
                $user->username = $resolved['username'];
                // Empty when the CSV has no email column value — the student adds
                // their own address in the biodata form on first login.
                $user->email = $resolved['email'] !== '' ? $resolved['email'] : null;
                $user->phone = $resolved['phone'];
                $user->level = $resolved['level'];
                $user->department_id = $resolved['department_id'];
                $user->program_id = $resolved['program_id'];
                $user->status = 1;

                $dept = \app\models\Department::findOne(['id' => (int) $resolved['department_id']]);
                $user->faculty = $dept ? $dept->faculty : null;
                // Default password is the surname in lowercase.
                $user->setPassword(
                    $resolved['password'] !== ''
                        ? $resolved['password']
                        : strtolower((string) $resolved['last_name'])
                );
                $user->save();

                // Open the student's record for the session on that row.
                \app\models\StudentSession::enrol(
                    (int) $user->id,
                    (string) ($resolved['session'] ?? \app\models\AcademicSession::currentName()),
                    [
                        'level' => $resolved['level'],
                        'department_id' => $resolved['department_id'],
                        'program_id' => $resolved['program_id'],
                    ],
                    $this->admin()->id
                );

                // A "paid" cell records a confirmed payment for that student.
                if (!empty($resolved['paid'])) {
                    WorkflowService::recordConfirmedPayment($user, $this->admin()->id);
                }

                $state['created']++;
                $seen['matric'][$m] = $rowNo;
                $seen['email'][$e] = $rowNo;
            } catch (\Throwable $ex) {
                $state['skipped']++;
                $state['failures'][] = ['row' => $rowNo, 'reason' => $ex->getMessage()];
            }
        }

        $state['cursor'] = $end;
        $done = $end >= (int) $state['total'];

        if ($done) {
            // Keep a compact summary, drop the raw rows.
            unset($state['rows'], $state['headers']);
            $state['finished'] = date('Y-m-d H:i:s');
            ActivityLog::log(
                'students.imported',
                sprintf('CSV import finished: %d created, %d skipped', $state['created'], $state['skipped']),
                'student',
                0
            );
        }

        StudentImportService::store($state);

        echo json_encode([
            'done'    => $done,
            'cursor'  => $end,
            'total'   => (int) $state['total'],
            'created' => (int) $state['created'],
            'skipped' => (int) $state['skipped'],
            'percent' => (int) $state['total'] > 0 ? (int) round($end / (int) $state['total'] * 100) : 100,
            'failures' => array_slice($state['failures'], -20),
        ]);
    }

    public function importStudentsReset()
    {
        $this->denyUnlessAllowed('users');
        StudentImportService::clear();
        redirect('/manage/students');
    }

    /* ----------------------------------------------- academic sessions */

    public function sessions()
    {
        $this->denyUnlessAllowed('users');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');

        $sql = 'SELECT * FROM academic_sessions';
        $countSql = 'SELECT COUNT(*) AS c FROM academic_sessions';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where[] = 'name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'starts_on DESC, id DESC');

        // Decorate with how many students carry a record in each session.
        $rows = $pager['rows'];
        foreach ($rows as $i => $r) {
            $count = 0;
            if (!empty($r['id'])) {
                $count = (int) (db()->fetchOne(
                    'SELECT COUNT(*) AS c FROM student_sessions WHERE session_id = ?',
                    [(int) $r['id']]
                )['c'] ?? 0);
            }
            $rows[$i]['students'] = $count;
        }
        $pager['rows'] = $rows;

        return $this->render('manage/sessions', [
            'title' => 'Academic sessions',
            'heading' => 'Academic sessions',
            'subheading' => 'The SIWES years students are recorded under',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerSession\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Add session</button>',
            'rows' => $rows,
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'current' => \app\models\AcademicSession::currentName(),
        ]);
    }

    public function saveSession(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();
        $name = trim((string) ($data['name'] ?? ''));

        $errors = [];
        if (!preg_match('/^\d{4}\/\d{4}$/', $name)) {
            $errors['name'][] = 'Use the format 2026/2027.';
        } elseif (!((int) substr($name, 5) === (int) substr($name, 0, 4) + 1)) {
            $errors['name'][] = 'The second year must follow the first.';
        } elseif (\app\models\AcademicSession::exists($name)) {
            $errors['name'][] = 'That session already exists.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $start = (int) substr($name, 0, 4);
        $session = new \app\models\AcademicSession();
        $session->name = $name;
        $session->starts_on = $start . '-09-01';
        $session->ends_on = ($start + 1) . '-08-31';
        $session->status = 1;
        $session->is_current = !empty($data['is_current']) ? 1 : 0;
        $session->save();

        if ($session->is_current) {
            db()->query('UPDATE academic_sessions SET is_current = 0 WHERE id <> ?', [(int) $session->id]);
        }

        ActivityLog::log('session.created', 'Academic session ' . $name . ' added', 'session', $session->id);
        session()->setFlash('success', 'Academic session ' . $name . ' added.');
        redirect('/manage/sessions');
    }

    public function setCurrentSession(Request $request, string $id)
    {
        $this->denyUnlessAllowed('users');
        $session = \app\models\AcademicSession::find((int) $id);
        if (!$session) {
            session()->setFlash('error', 'Session not found.');
            redirect('/manage/sessions');
        }

        db()->query('UPDATE academic_sessions SET is_current = 0');
        db()->query('UPDATE academic_sessions SET is_current = 1 WHERE id = ?', [(int) $session->id]);

        ActivityLog::log('session.current', 'Current session set to ' . $session->name, 'session', (int) $session->id);
        session()->setFlash('success', $session->name . ' is now the current session.');
        redirect('/manage/sessions');
    }

    public function departments()
    {
        $this->denyUnlessAllowed('departments');
        $filter = (string) ($_GET['filter'] ?? '');
        $search = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT d.*, a.name AS coordinator, f.name AS faculty_name
                FROM departments d
                LEFT JOIN admins a ON a.id = d.coordinator_id
                LEFT JOIN faculties f ON f.id = d.faculty_id';
        $countSql = 'SELECT COUNT(*) AS c FROM departments d';
        $params = [];
        $where = [];
        if ($filter === 'unassigned') {
            $where[] = 'd.coordinator_id IS NULL';
        } elseif ($filter === 'assigned') {
            $where[] = 'd.coordinator_id IS NOT NULL';
        }
        if ($search !== '') {
            $where[] = '(d.name LIKE ? OR d.code LIKE ? OR d.faculty LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'd.name ASC');

        $unassigned = (int) (db()->fetchOne(
            'SELECT COUNT(*) AS c FROM departments WHERE coordinator_id IS NULL'
        )['c'] ?? 0);

        return $this->render('manage/departments', [
            'title' => 'Departments',
            'heading' => 'Departments',
            'subheading' => 'Departments and their SIWES coordinators',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'coordinators' => Admin::getAll(),
            'faculties' => Faculty::active(),
            'filter' => $filter,
            'search' => $search,
            'unassignedCount' => $unassigned,
        ]);
    }

    public function saveDepartment(Request $request)
    {
        $this->denyUnlessAllowed('departments');
        $data = $request->getBody();
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new ValidationException([
                'code' => $code === '' ? ['Department code is required.'] : [],
                'name' => $name === '' ? ['Department name is required.'] : [],
            ]);
        }

        $editId = (int) ($data['id'] ?? 0);
        $dept = $editId > 0 ? Department::find($editId) : new Department();
        if (!$dept) {
            $dept = new Department();
            $editId = 0;
        }

        $facultyId = (int) ($data['faculty_id'] ?? 0);
        $facultyName = null;
        if ($facultyId > 0) {
            $faculty = Faculty::find($facultyId);
            $facultyName = $faculty ? $faculty->name : null;
        }
        if (!$facultyName) {
            // Free text still allowed when no faculty record exists yet.
            $facultyName = trim((string) ($data['faculty'] ?? '')) ?: null;
        }

        $dept->code = $code;
        $dept->name = $name;
        $dept->faculty = $facultyName;
        $dept->faculty_id = $facultyId > 0 ? $facultyId : null;
        $dept->coordinator_id = isset($data['coordinator_id']) && (int) $data['coordinator_id'] > 0 ? (int) $data['coordinator_id'] : null;
        if ($editId === 0) {
            $dept->status = 1;
        }
        $dept->save();

        if ($editId > 0) {
            ActivityLog::log('department.update', 'Department #' . $editId . ' updated', 'department', $editId);
            session()->setFlash('success', 'Department updated.');
        } else {
            session()->setFlash('success', 'Department created.');
        }
        redirect('/manage/departments');
    }

    /** Toggle a department's active flag from the list. */
    public function toggleDepartment(Request $request, string $id)
    {
        $this->denyUnlessAllowed('departments');
        $dept = Department::find((int) $id);
        if ($dept) {
            $dept->status = (int) $dept->status === 1 ? 0 : 1;
            $dept->save();
            session()->setFlash('success', $dept->status === 1 ? 'Department activated.' : 'Department deactivated.');
        }
        redirect('/manage/departments');
    }

    /**
     * Assign (or clear) the SIWES coordinator for an existing department.
     * This is how departments listed as "Unassigned" get an owner.
     */
    public function assignDepartmentCoordinator(Request $request, string $id)
    {
        $this->denyUnlessAllowed('departments');
        $dept = Department::find((int) $id);
        if (!$dept) {
            redirect('/manage/departments');
        }

        $data = $request->getBody();
        $coordinatorId = isset($data['coordinator_id']) ? (int) $data['coordinator_id'] : 0;

        if ($coordinatorId > 0) {
            $admin = Admin::find($coordinatorId);
            if (!$admin) {
                throw new ValidationException(['coordinator_id' => ['Choose a valid administrator.']]);
            }
        }

        $dept->coordinator_id = $coordinatorId > 0 ? $coordinatorId : null;
        $dept->save();

        ActivityLog::log(
            'department.coordinator',
            'Coordinator for ' . $dept->name . ' set to ' . ($coordinatorId > 0 ? (Admin::find($coordinatorId)?->name ?? '#' . $coordinatorId) : 'Unassigned'),
            'department',
            $dept->id
        );
        session()->setFlash('success', $coordinatorId > 0 ? 'Coordinator assigned.' : 'Coordinator cleared.');
        redirect('/manage/departments');
    }

    public function programs()
    {
        $this->denyUnlessAllowed('programs');

        $search = trim((string) ($_GET['q'] ?? ''));
        $level  = (string) ($_GET['level'] ?? '');

        $sql = 'SELECT p.*, d.name AS department FROM programs p LEFT JOIN departments d ON d.id = p.department_id';
        $countSql = 'SELECT COUNT(*) AS c FROM programs p LEFT JOIN departments d ON d.id = p.department_id';
        $where = [];
        $params = [];
        if ($level !== '') {
            $where[] = 'p.level = ?';
            $params[] = $level;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(d.name LIKE ? OR p.type LIKE ?)';
            array_push($params, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'p.id DESC');

        $levels = array_map(fn ($r) => (string) $r['level'], db()->fetchAll('SELECT DISTINCT level FROM programs ORDER BY level'));

        return $this->render('manage/programs', [
            'title' => 'Programmes',
            'heading' => 'SIWES programmes',
            'subheading' => 'Duration and level per department',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerProgram\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Add programme</button>',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'level' => $level,
            'levels' => $levels,
            'departments' => Department::active(),
        ]);
    }

    public function saveProgram(Request $request)
    {
        $this->denyUnlessAllowed('programs');
        $data = $request->getBody();
        $departmentId = (int) ($data['department_id'] ?? 0);
        if ($departmentId <= 0) {
            throw new ValidationException(['department_id' => ['Select a department.']]);
        }

        $editId = (int) ($data['id'] ?? 0);
        $program = $editId > 0 ? Program::find($editId) : new Program();
        if (!$program) {
            $program = new Program();
            $editId = 0;
        }

        $program->department_id = $departmentId;
        $program->level = trim((string) ($data['level'] ?? '400')) ?: '400';
        $program->type = in_array($data['type'] ?? 'SIWES', ['SIWES', 'SWEP'], true) ? (string) $data['type'] : 'SIWES';
        $program->duration_months = max(1, (int) ($data['duration_months'] ?? 6));
        if ($editId === 0) {
            // Session is fixed when the programme is created; editing keeps it.
            $program->session = WorkflowService::session();
            $program->status = 1;
        }
        $program->save();

        if ($editId > 0) {
            ActivityLog::log('program.update', 'Programme #' . $editId . ' updated', 'program', $editId);
            session()->setFlash('success', 'Programme updated.');
        } else {
            session()->setFlash('success', 'Programme created.');
        }
        redirect('/manage/programs');
    }

    /** Toggle a programme's active flag from the list. */
    public function toggleProgram(Request $request, string $id)
    {
        $this->denyUnlessAllowed('programs');
        $program = Program::find((int) $id);
        if ($program) {
            $program->status = (int) $program->status === 1 ? 0 : 1;
            $program->save();
            session()->setFlash('success', $program->status === 1 ? 'Programme activated.' : 'Programme deactivated.');
        }
        redirect('/manage/programs');
    }

    /** Masters list: the full student register, filterable and exportable as CSV. */
    public function mastersList()
    {
        $this->denyUnlessAllowed('users');
        [$rows, $applied] = $this->masterListRows();

        $exportQuery = [];
        foreach (['q', 'department', 'faculty', 'level', 'programme', 'payment'] as $k) {
            $v = (string) ($_GET[$k] ?? '');
            if ($v !== '') {
                $exportQuery[$k] = $v;
            }
        }

        $levels = array_map(
            fn ($r) => (string) $r['level'],
            db()->fetchAll("SELECT DISTINCT level FROM users WHERE account_type = 'student' AND level IS NOT NULL AND level <> '' ORDER BY level")
        );

        return $this->render('manage/masters-list', [
            'title' => 'Masters list',
            'heading' => 'Masters list',
            'subheading' => 'Every student record, filterable and exportable as CSV',
            'actions' => '<a href="/manage/masters-list/export' . ($exportQuery ? '?' . e(http_build_query($exportQuery)) : '') . '" class="rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white no-underline hover:bg-navy-dark">Export CSV</a>',
            'rows' => $rows,
            'total' => count($rows),
            'applied' => $applied,
            'departments' => Department::active(),
            'faculties' => Faculty::active(),
            'levels' => $levels,
            'programmes' => \app\services\ProgrammeSettings::programmes(),
            'search' => (string) ($_GET['q'] ?? ''),
            'department' => (int) ($_GET['department'] ?? 0),
            'faculty' => (int) ($_GET['faculty'] ?? 0),
            'level' => (string) ($_GET['level'] ?? ''),
            'programme' => strtoupper((string) ($_GET['programme'] ?? '')),
            'payment' => (string) ($_GET['payment'] ?? ''),
        ]);
    }

    /** CSV of the student records, honouring the Masters-list filters. */
    public function exportMastersList()
    {
        $this->denyUnlessAllowed('users');
        [$rows, $applied] = $this->masterListRows();

        $records = [];
        foreach ($rows as $i => $r) {
            $records[] = [
                $i + 1,
                (string) ($r['username'] ?? ''),
                (string) ($r['last_name'] ?? ''),
                (string) ($r['first_name'] ?? ''),
                (string) ($r['middle_name'] ?? ''),
                (string) ($r['email'] ?? ''),
                (string) ($r['phone'] ?? ''),
                (string) ($r['department'] ?? ''),
                (string) ($r['faculty'] ?? ''),
                (string) ($r['level'] ?? ''),
                (string) ($r['programme'] ?? 'SIWES'),
                (string) ($r['session'] ?? ''),
                (string) ($r['organisation'] ?? ''),
                (string) ($r['supervisor'] ?? ''),
                (string) ($r['placement_status'] ?? ''),
                (string) ($r['payment_status'] ?? ''),
                (string) ($r['letter_status'] ?? ''),
            ];
        }

        ActivityLog::log('masters.export', count($records) . ' student record(s) exported', 'user', 0);

        \app\services\CsvExport::download(
            'masters-list',
            ['S/N', 'Matric', 'Surname', 'First name', 'Middle name', 'Email', 'Phone',
             'Department', 'Faculty', 'Level', 'Programme', 'Session', 'Organisation',
             'Industry supervisor', 'Placement status', 'Payment', 'Acceptance letter'],
            $records,
            ['title' => 'Ajayi Crowther University — SIWES Masters List', 'filters' => $applied]
        );
    }

    /**
     * Shared query for the Masters list screen and its CSV export.
     *
     * @return array{0: array, 1: array} [rows, applied-filter labels]
     */
    private function masterListRows(): array
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $departmentId = (int) ($_GET['department'] ?? 0);
        $facultyId = (int) ($_GET['faculty'] ?? 0);
        $level = trim((string) ($_GET['level'] ?? ''));
        $programme = strtoupper(trim((string) ($_GET['programme'] ?? '')));
        $payment = (string) ($_GET['payment'] ?? '');

        $sql = "SELECT u.id, u.username, u.first_name, u.middle_name, u.last_name, u.email, u.phone, u.level,
                       d.name AS department, COALESCE(f.name, d.faculty) AS faculty,
                       COALESCE(pg.type, 'SIWES') AS programme,
                       (SELECT a2.name FROM student_sessions ss
                          INNER JOIN academic_sessions a2 ON a2.id = ss.session_id
                          WHERE ss.user_id = u.id ORDER BY ss.id DESC LIMIT 1) AS session,
                       (SELECT pl.company_name FROM placements pl WHERE pl.user_id = u.id ORDER BY pl.id DESC LIMIT 1) AS organisation,
                       (SELECT pl.supervisor_name FROM placements pl WHERE pl.user_id = u.id ORDER BY pl.id DESC LIMIT 1) AS supervisor,
                       (SELECT pl.status FROM placements pl WHERE pl.user_id = u.id ORDER BY pl.id DESC LIMIT 1) AS placement_status,
                       (SELECT p.status FROM payments p WHERE p.user_id = u.id AND p.status = 'confirmed' ORDER BY p.id DESC LIMIT 1) AS payment_status,
                       (SELECT al.status FROM acceptance_letters al WHERE al.user_id = u.id ORDER BY al.id DESC LIMIT 1) AS letter_status
                FROM users u
                LEFT JOIN departments d ON d.id = u.department_id
                LEFT JOIN faculties f ON f.id = d.faculty_id
                LEFT JOIN programs pg ON pg.id = u.program_id
                WHERE u.account_type = 'student'";

        $params = [];
        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            array_push($params, $term, $term, $term, $term);
        }
        if ($departmentId > 0) {
            $sql .= ' AND u.department_id = ?';
            $params[] = $departmentId;
        }
        if ($facultyId > 0) {
            $sql .= ' AND d.faculty_id = ?';
            $params[] = $facultyId;
        }
        if ($level !== '') {
            $sql .= ' AND u.level = ?';
            $params[] = $level;
        }
        if ($programme !== '') {
            $sql .= " AND UPPER(COALESCE(pg.type, 'SIWES')) = ?";
            $params[] = $programme;
        }
        if ($payment === 'paid') {
            $sql .= " AND EXISTS (SELECT 1 FROM payments p2 WHERE p2.user_id = u.id AND p2.status = 'confirmed')";
        } elseif ($payment === 'unpaid') {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM payments p2 WHERE p2.user_id = u.id AND p2.status = 'confirmed')";
        }
        $sql .= ' ORDER BY u.last_name, u.first_name, u.id';

        $applied = [];
        if ($search !== '')         { $applied['Search'] = $search; }
        if ($departmentId > 0)      { $d = Department::find($departmentId); $applied['Department'] = $d ? $d->name : '#' . $departmentId; }
        if ($facultyId > 0)         { $f = Faculty::find($facultyId); $applied['Faculty'] = $f ? $f->name : '#' . $facultyId; }
        if ($level !== '')          { $applied['Level'] = $level; }
        if ($programme !== '')      { $applied['Programme'] = $programme; }
        if ($payment !== '')        { $applied['Payment'] = ucfirst($payment); }

        return [db()->fetchAll($sql, $params), $applied];
    }

    /* ------------------------------------------------------------- faculties */

    public function faculties()
    {
        $this->denyUnlessAllowed('departments');
        $search = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT f.*,
                       (SELECT COUNT(*) FROM departments d WHERE d.faculty_id = f.id) AS departments
                FROM faculties f';
        $countSql = 'SELECT COUNT(*) AS c FROM faculties f';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE f.name LIKE ? OR f.code LIKE ?';
            $countSql .= ' WHERE f.name LIKE ? OR f.code LIKE ?';
            $term = '%' . $search . '%';
            $params = [$term, $term];
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'f.name ASC');

        return $this->render('manage/faculties', [
            'title' => 'Faculties',
            'heading' => 'Faculties',
            'subheading' => 'Colleges and faculties that group departments',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerFaculty\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Add faculty</button>',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
        ]);
    }

    public function saveFaculty(Request $request)
    {
        $this->denyUnlessAllowed('departments');
        $data = $request->getBody();
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new ValidationException([
                'code' => $code === '' ? ['Faculty code is required.'] : [],
                'name' => $name === '' ? ['Faculty name is required.'] : [],
            ]);
        }

        $editId = (int) ($data['id'] ?? 0);
        $faculty = $editId > 0 ? Faculty::find($editId) : new Faculty();
        if (!$faculty) {
            $faculty = new Faculty();
            $editId = 0;
        }
        $faculty->code = $code;
        $faculty->name = $name;
        if ($editId === 0) {
            $faculty->status = 1;
        }
        $faculty->save();

        // Keep the denormalised departments.faculty text in step.
        db()->query('UPDATE departments SET faculty = ? WHERE faculty_id = ?', [$name, (int) $faculty->id]);

        if ($editId > 0) {
            session()->setFlash('success', 'Faculty updated.');
        } else {
            session()->setFlash('success', 'Faculty created.');
        }
        redirect('/manage/faculties');
    }

    public function toggleFaculty(Request $request, string $id)
    {
        $this->denyUnlessAllowed('departments');
        $faculty = Faculty::find((int) $id);
        if ($faculty) {
            $faculty->status = (int) $faculty->status === 1 ? 0 : 1;
            $faculty->save();
            session()->setFlash('success', $faculty->status === 1 ? 'Faculty activated.' : 'Faculty deactivated.');
        }
        redirect('/manage/faculties');
    }

    /* ---------------------------------------------------- attachment letters */

    public function letters()
    {
        $this->denyUnlessAllowed('users');
        $search = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT l.*, u.first_name, u.middle_name, u.last_name, u.username, d.name AS department
                FROM attachment_letters l
                LEFT JOIN users u ON u.id = l.user_id
                LEFT JOIN departments d ON d.id = u.department_id';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE l.organisation_name LIKE ? OR l.reference LIKE ?
                      OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ?';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term, $term, $term];
        }

        $countSql = 'SELECT COUNT(*) AS c FROM attachment_letters l LEFT JOIN users u ON u.id = l.user_id';
        $countParams = [];
        if ($search !== '') {
            $countSql .= ' WHERE l.organisation_name LIKE ? OR l.reference LIKE ?
                           OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ?';
            $countParams = $params;
        }

        $pager = paginate($sql, $params, $countSql, $countParams, 15, 'l.id DESC');

        return $this->render('manage/letters', [
            'title' => 'Attachment letters',
            'heading' => 'Attachment letters',
            'subheading' => 'Every industrial attachment request issued',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
        ]);
    }

    public function editLetter(Request $request, string $uuid)
    {
        $this->denyUnlessAllowed('users');
        $letter = \app\models\AttachmentLetter::findByUuid($uuid);
        if (!$letter) {
            session()->setFlash('error', 'Letter not found.');
            redirect('/manage/letters');
        }
        $student = User::find((int) $letter->user_id);

        return $this->render('manage/letter-edit', [
            'title' => 'Edit letter',
            'heading' => 'Edit attachment letter',
            'subheading' => $letter->reference,
            'letter' => $letter,
            'student' => $student,
        ]);
    }

    public function updateLetter(Request $request, string $uuid)
    {
        $this->denyUnlessAllowed('users');
        $letter = \app\models\AttachmentLetter::findByUuid($uuid);
        if (!$letter) {
            session()->setFlash('error', 'Letter not found.');
            redirect('/manage/letters');
        }

        $data = $request->getBody();
        $organisation = trim((string) ($data['organisation_name'] ?? ''));
        if ($organisation === '') {
            throw new ValidationException(['organisation_name' => ['Organisation name is required.']]);
        }

        $letter->organisation_name = $organisation;
        $letter->organisation_city = trim((string) ($data['organisation_city'] ?? '')) ?: null;
        $letter->organisation_address = trim((string) ($data['organisation_address'] ?? '')) ?: null;
        $letter->attention = trim((string) ($data['attention'] ?? '')) ?: null;
        $letter->letter_date = ($data['letter_date'] ?? '') ?: date('Y-m-d');
        $letter->reference = trim((string) ($data['reference'] ?? $letter->reference)) ?: $letter->reference;

        $body = trim((string) ($data['body_override'] ?? ''));
        $letter->body_override = $body !== '' ? $body : null;
        $letter->save();

        // The fitted-PDF render is cached; drop it so the edit is reflected.
        \app\services\LetterRenderer::forget($letter);

        ActivityLog::log('letter.updated', 'Letter ' . $letter->reference . ' updated', 'letter', $letter->id);
        session()->setFlash('success', 'Letter updated.');
        redirect('/manage/letters/' . $letter->uuid . '/edit');
    }

    public function printLetter(Request $request, string $uuid)
    {
        $this->denyUnlessAllowed('users');
        $letter = \app\models\AttachmentLetter::findByUuid($uuid);
        if (!$letter) {
            redirect('/manage/letters');
        }
        $student = User::find((int) $letter->user_id);
        if (!$student) {
            redirect('/manage/letters');
        }

        echo \app\services\LetterRenderer::html($letter, $student);
        exit;
    }

    public function deleteLetter(Request $request, string $uuid)
    {
        $this->denyUnlessAllowed('users');
        $letter = \app\models\AttachmentLetter::findByUuid($uuid);
        if ($letter) {
            db()->query('DELETE FROM attachment_letters WHERE id = ?', [(int) $letter->id]);
            ActivityLog::log('letter.deleted', 'Letter ' . $letter->reference . ' deleted', 'letter', $letter->id);
        }
        session()->setFlash('success', 'Letter deleted.');
        redirect('/manage/letters');
    }

    /* ------------------------------------------- per-programme settings */

    /** Programme types index — one card per programme with headline counts. */
    public function programmes()
    {
        $this->denyUnlessAllowed('users');
        $kinds = [];
        foreach (\app\models\ProgramKind::every() as $kind) {
            $code = \app\services\ProgrammeSettings::normalize((string) $kind['code']);
            $kinds[] = [
                'code' => $code,
                'name' => (string) $kind['name'],
                'description' => (string) ($kind['description'] ?? ''),
                'duration_months' => (int) $kind['duration_months'],
                'levels' => (string) ($kind['levels'] ?? ''),
                'status' => (int) $kind['status'],
                'stats' => \app\services\ProgrammeSettings::stats($code),
            ];
        }

        return $this->render('manage/programmes', [
            'title' => 'Programme types',
            'heading' => 'Programme types',
            'subheading' => 'SIWES and every other programme the unit runs',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerProgrammeKind\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Add a programme</button>',
            'siwesStats' => \app\services\ProgrammeSettings::stats(\app\services\ProgrammeSettings::DEFAULT_CODE),
            'kinds' => $kinds,
        ]);
    }

    /** One programme: what it is, how it is configured, and quick actions. */
    public function showProgramme(Request $request, string $id)
    {
        $this->denyUnlessAllowed('users');
        $code = \app\services\ProgrammeSettings::normalize($id);
        $programmes = \app\services\ProgrammeSettings::programmes();
        $known = array_column($programmes, 'code');
        if (!in_array($code, $known, true)) {
            session()->setFlash('error', 'That programme does not exist.');
            redirect('/manage/programmes');
        }

        $snapshot = \app\services\ProgrammeSettings::snapshot($code);
        $kind = $snapshot['kind'];

        // Levels and the program rows that actually exist for this programme.
        $rows = [];
        try {
            $rows = db()->fetchAll(
                'SELECT p.id, p.level, p.duration_months, p.session, p.status, d.name AS department
                 FROM programs p LEFT JOIN departments d ON d.id = p.department_id
                 WHERE UPPER(p.type) = ? ORDER BY d.name, p.level',
                [$code]
            );
        } catch (\Throwable $e) {
            $rows = [];
        }

        return $this->render('manage/programme-show', [
            'title' => $snapshot['name'],
            'heading' => $snapshot['name'],
            'subheading' => $code === \app\services\ProgrammeSettings::DEFAULT_CODE
                ? 'Base programme — every other programme inherits from it'
                : (string) ($kind['description'] ?? 'Programme configuration and records'),
            'code' => $code,
            'snapshot' => $snapshot,
            'kind' => $kind,
            'stats' => \app\services\ProgrammeSettings::stats($code),
            'programRows' => $rows,
            'isDefault' => $code === \app\services\ProgrammeSettings::DEFAULT_CODE,
            'labels' => \app\services\ProgrammeSettings::LABELS,
            'selectOptions' => \app\services\ProgrammeSettings::SELECT_OPTIONS,
            'booleanKeys' => \app\services\ProgrammeSettings::BOOLEAN_KEYS,
            'logbookMode' => \app\services\LogbookService::mode($code),
            'acceptanceMode' => \app\services\AcceptancePolicy::mode($code),
        ]);
    }

    /**
     * One settings screen for every programme: SIWES plus each programme kind
     * (IT, SWEP, Teaching Practice, …). Values left blank inherit the SIWES
     * option, so a new programme behaves sensibly until it is tuned.
     */
    public function programmeSettings()
    {
        $this->denyUnlessAllowed('users');
        $code = \app\services\ProgrammeSettings::normalize((string) ($_GET['programme'] ?? \app\services\ProgrammeSettings::DEFAULT_CODE));

        return $this->render('manage/programme-settings', [
            'title' => 'Programme settings',
            'heading' => 'Programme settings',
            'subheading' => 'Fees, duration and approval rules per programme',
            'programmes' => \app\services\ProgrammeSettings::programmes(),
            'selected' => $code,
            'snapshot' => \app\services\ProgrammeSettings::snapshot($code),
            'labels' => \app\services\ProgrammeSettings::LABELS,
            'selectOptions' => \app\services\ProgrammeSettings::SELECT_OPTIONS,
            'booleanKeys' => \app\services\ProgrammeSettings::BOOLEAN_KEYS,
            'defaultCode' => \app\services\ProgrammeSettings::DEFAULT_CODE,
        ]);
    }

    public function saveProgrammeSettings(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();
        $code = \app\services\ProgrammeSettings::normalize((string) ($data['programme'] ?? \app\services\ProgrammeSettings::DEFAULT_CODE));

        $written = \app\services\ProgrammeSettings::save($code, $data);

        // Switching a mode re-syncs the existing records for that programme.
        $logbookMode = \app\services\ProgrammeSettings::get($code, 'logbook_approval_mode');
        if ($logbookMode === \app\services\LogbookService::MODE_AUTO || $logbookMode === \app\services\LogbookService::MODE_MANUAL) {
            if (\app\services\ProgrammeSettings::isDefault($code)) {
                \app\services\LogbookService::syncMode($logbookMode);
            } else {
                $this->syncProgrammeLogbook($code, $logbookMode);
            }
        }

        ActivityLog::log('settings.programme', $written . ' setting(s) saved for ' . $code, 'setting', 0);
        session()->setFlash('success', 'Settings saved for ' . ($code === \app\services\ProgrammeSettings::DEFAULT_CODE ? 'SIWES' : $code) . '.');
        redirect('/manage/programme-settings?programme=' . urlencode($code));
    }

    /** Bring existing logbook entries of one programme in line with a mode. */
    private function syncProgrammeLogbook(string $code, string $mode): int
    {
        $status = $mode === \app\services\LogbookService::MODE_AUTO ? 'pending' : 'approved';
        $target = $mode === \app\services\LogbookService::MODE_AUTO ? 'approved' : 'pending';
        try {
            $stmt = db()->query(
                "UPDATE monitoring_logs SET status = ?, updated_at = ?
                 WHERE status = ? AND user_id IN (
                     SELECT u.id FROM users u JOIN programs p ON p.id = u.program_id WHERE UPPER(p.type) = ?
                 )",
                [$target, date('Y-m-d H:i:s'), $status, $code]
            );
            return (int) $stmt->rowCount();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Add or update a programme kind. */
    public function saveProgrammeKind(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $result = \app\services\ProgrammeSettings::saveKind($request->getBody());
        if (!$result['ok']) {
            session()->setFlash('error', (string) ($result['error'] ?? 'Could not save the programme.'));
            redirect('/manage/programme-settings');
        }

        ActivityLog::log('settings.programme_kind', 'Programme ' . $result['code'] . ($result['created'] ? ' added' : ' updated'), 'setting', 0);
        session()->setFlash('success', 'Programme saved.');
        redirect('/manage/programme-settings?programme=' . urlencode((string) $result['code']));
    }

    /** Enable or disable a programme. */
    public function toggleProgrammeKind(Request $request, string $id)
    {
        $this->denyUnlessAllowed('users');
        $code = \app\services\ProgrammeSettings::normalize($id);
        \app\services\ProgrammeSettings::toggleKind($code);
        session()->setFlash('success', 'Programme visibility updated.');
        redirect('/manage/programme-settings?programme=' . urlencode($code));
    }

    /* ------------------------------------------------- programme settings */
    public function settings()
    {
        $this->denyUnlessAllowed('users');

        return $this->render('manage/settings', [
            'title' => 'SIWES settings',
            'heading' => 'SIWES programme settings',
            'subheading' => 'Session, fees, placement rules and import defaults',
            'groups' => \app\models\SiwesSetting::grouped(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();

        $rows = \app\models\SiwesSetting::rows();
        $updated = 0;
        foreach ($rows as $row) {
            $key = (string) $row['setting_key'];
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if ($row['input_type'] === 'boolean') {
                $value = $value ? '1' : '0';
            }
            \app\models\SiwesSetting::put($key, is_array($value) ? implode(',', $value) : (string) $value);
            $updated++;
        }
        \app\models\SiwesSetting::forget();

        // Switching the logbook or acceptance mode re-syncs existing records.
        $acceptanceMode = \app\models\SiwesSetting::get('acceptance_approval_mode');
        if ($acceptanceMode === \app\services\AcceptancePolicy::MODE_AUTO || $acceptanceMode === \app\services\AcceptancePolicy::MODE_MANUAL) {
            \app\services\AcceptancePolicy::syncMode($acceptanceMode);
        }

        // Switching the logbook mode re-syncs the existing records immediately.
        $mode = \app\models\SiwesSetting::get('logbook_approval_mode');
        if ($mode === \app\services\LogbookService::MODE_AUTO || $mode === \app\services\LogbookService::MODE_MANUAL) {
            if (\app\services\LogbookService::syncMode($mode) > 0) {
                ActivityLog::log('settings.updated', $updated . ' SIWES setting(s) updated', 'setting', 0);
                session()->setFlash('success', 'Settings saved. Existing logbook entries were updated to match the new approval mode.');
                redirect('/manage/settings');
            }
        }

        // Switching the logbook mode re-syncs the existing records immediately.
        $mode = \app\models\SiwesSetting::get('logbook_approval_mode');
        if ($mode === \app\services\LogbookService::MODE_AUTO || $mode === \app\services\LogbookService::MODE_MANUAL) {
            $changed = \app\services\LogbookService::syncMode($mode);
            if ($changed > 0) {
                session()->setFlash('success', 'Settings saved. ' . $changed . ' existing logbook entr' . ($changed === 1 ? 'y' : 'ies') . ' updated to match the approval mode.');
                redirect('/manage/settings');
            }
        }

        ActivityLog::log('settings.updated', $updated . ' SIWES setting(s) updated', 'setting', 0);
        session()->setFlash('success', 'Settings saved.');
        redirect('/manage/settings');
    }

    public function admins()
    {
        $this->denyUnlessAllowed('admins');

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $role   = (string) ($_GET['role'] ?? '');

        $sql = 'SELECT a.* FROM admins a';
        $countSql = 'SELECT COUNT(*) AS c FROM admins a';
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($role !== '') {
            $where[] = 'a.role = ?';
            $params[] = $role;
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ?)';
            array_push($params, $term, $term, $term);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
            $countSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $pager = paginate($sql, $params, $countSql, $params, 15, 'a.id ASC');
        $roles = (new Admin())->roles();

        return $this->render('manage/admins', [
            'title' => 'Administrators',
            'heading' => 'Administrators',
            'subheading' => 'Staff with access to this console',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerAdd\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Add administrator</button>',
            'rows' => $pager['rows'],
            'pager' => $pager,
            'search' => $search,
            'status' => $status,
            'role' => $role,
            'roles' => $roles,
        ]);
    }

    public function saveAdmin(Request $request)
    {
        $this->denyUnlessAllowed('admins');
        $data = $request->getBody();
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors['name'][] = 'Name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'][] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors['password'][] = 'Password must be at least 8 characters.';
        }
        if (!$errors && Admin::findOne(['email' => $email])) {
            $errors['email'][] = 'An administrator with this email already exists.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $admin = new Admin();
        $admin->name = $name;
        $admin->email = $email;
        $admin->password = password_hash($password, PASSWORD_DEFAULT);
        $admin->role = (string) ($data['role'] ?? Admin::ROLE_OFFICER);
        $admin->phone = trim((string) ($data['phone'] ?? '')) ?: null;
        $admin->status = 1;
        $admin->save();

        ActivityLog::log('admin.created', 'Administrator ' . $name . ' created', 'admin', $admin->id);
        session()->setFlash('success', 'Administrator added.');
        redirect('/manage/admins');
    }

    public function updateAdmin(Request $request, string $id)
    {
        $this->denyUnlessAllowed('admins');
        $admin = Admin::findOne(['id' => (int) $id]);
        if (!$admin) {
            session()->setFlash('error', 'Administrator not found.');
            redirect('/manage/admins');
        }

        $data  = $request->getBody();
        $name  = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $status = (int) ($data['status'] ?? 1) === 1 ? 1 : 0;

        $errors = [];
        if ($name === '') {
            $errors['edit_name'][] = 'Name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['edit_email'][] = 'Enter a valid email address.';
        }
        $dupe = Admin::findOne(['email' => $email]);
        if ($dupe && (int) $dupe->id !== (int) $admin->id) {
            $errors['edit_email'][] = 'Another administrator already uses this email.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors['edit_password'][] = 'Password must be at least 8 characters.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $admin->name  = $name;
        $admin->email = $email;
        $admin->role  = (string) ($data['role'] ?? $admin->role);
        $admin->phone = trim((string) ($data['phone'] ?? '')) ?: null;
        $admin->status = $status;
        if ($password !== '') {
            $admin->password = password_hash($password, PASSWORD_DEFAULT);
        }
        $admin->save();

        ActivityLog::log('admin.updated', 'Administrator ' . $name . ' updated', 'admin', $admin->id);
        session()->setFlash('success', 'Administrator updated.');
        redirect('/manage/admins');
    }
}