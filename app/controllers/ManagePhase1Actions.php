<?php

namespace app\controllers;

use app\models\ActivityLog;
use app\models\Payment;
use app\models\User;
use app\services\WorkflowService;
use core\Request;
use core\ValidationException;

/**
 * Phase-1 management actions: letterhead, payment gateway settings, acceptance
 * review, receipts, certificates and the industry/placement lists.
 *
 * Kept in its own trait so ManageController stays a readable size.
 */
trait ManagePhase1Actions
{
    /* ------------------------------------------------ letterhead / stamp */

    public function letterhead()
    {
        $this->denyUnlessAllowed('users');

        return $this->render('manage/letterhead', [
            'title' => 'Letterhead & stamp',
            'heading' => 'Letterhead, signature and stamp',
            'subheading' => 'Director details and the images printed on every letter',
            'values' => \app\services\Letterhead::all(),
        ]);
    }

    public function saveLetterhead(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();

        $keys = [
            'director_name', 'director_credentials', 'unit_name',
            'mission_statement', 'vision_statement',
        ];
        foreach ($keys as $key) {
            \app\models\SiwesSetting::put('letterhead_' . $key, trim((string) ($data[$key] ?? '')));
        }

        ActivityLog::log('letterhead.updated', 'Letterhead details updated', 'settings', 0);
        session()->setFlash('success', 'Letterhead updated.');
        redirect('/manage/letterhead');
    }

    /**
     * Upload the signature or stamp image (PNG recommended for a transparent
     * background). The previous file is removed after the new one is saved.
     */
    public function uploadLetterheadImage(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();
        $kind = (string) ($data['kind'] ?? '');
        if (!in_array($kind, ['signature', 'stamp'], true)) {
            throw new ValidationException(['kind' => ['Choose signature or stamp.']]);
        }

        $file = $_FILES['image'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new ValidationException(['image' => ['Choose an image to upload.']]);
        }
        if (((int) $file['size']) > 2 * 1024 * 1024) {
            throw new ValidationException(['image' => ['The image must be 2 MB or smaller.']]);
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            throw new ValidationException(['image' => ['Upload a PNG or JPG image.']]);
        }

        $dir = \core\Application::$ROOT_DIR . '/storage/uploads/letterhead';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new ValidationException(['image' => ['The upload folder could not be created.']]);
        }

        $stored = $kind . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            throw new ValidationException(['image' => ['The image could not be saved.']]);
        }

        // Remove the old file (only inside our own folder).
        $old = \app\services\Letterhead::get($kind . '_path');
        if ($old !== '') {
            $abs = \core\Application::$ROOT_DIR . '/' . ltrim($old, '/');
            if (is_file($abs) && str_contains(str_replace('\\', '/', $abs), '/storage/uploads/letterhead/')) {
                @unlink($abs);
            }
        }

        \app\models\SiwesSetting::put('letterhead_' . $kind . '_path', 'storage/uploads/letterhead/' . $stored);
        ActivityLog::log('letterhead.image', ucfirst($kind) . ' image uploaded', 'settings', 0);
        session()->setFlash('success', ucfirst($kind) . ' image updated.');
        redirect('/manage/letterhead');
    }

    public function removeLetterheadImage(Request $request)
    {
        $this->denyUnlessAllowed('users');
        $data = $request->getBody();
        $kind = (string) ($data['kind'] ?? '');
        if (!in_array($kind, ['signature', 'stamp'], true)) {
            redirect('/manage/letterhead');
        }
        $old = \app\services\Letterhead::get($kind . '_path');
        if ($old !== '') {
            $abs = \core\Application::$ROOT_DIR . '/' . ltrim($old, '/');
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
        \app\models\SiwesSetting::put('letterhead_' . $kind . '_path', '');
        session()->setFlash('success', ucfirst($kind) . ' image removed.');
        redirect('/manage/letterhead');
    }

    /* ------------------------------------------------- payment gateway */

    public function paymentSettings()
    {
        $this->denyUnlessAllowed('payments.manage');

        $rows = db()->fetchAll('SELECT * FROM payment_settings ORDER BY sort_order, id');

        return $this->render('manage/payment-settings', [
            'title' => 'Payment settings',
            'heading' => 'Payment settings',
            'subheading' => 'Manual bursary payments, online (Paystack) payments, or both',
            'rows' => $rows,
        ]);
    }

    public function savePaymentSettings(Request $request)
    {
        $this->denyUnlessAllowed('payments.manage');
        $data = $request->getBody();

        $allowed = ['payment_mode', 'paystack_public_key', 'paystack_secret_key', 'paystack_base_url', 'logbook_fee', 'receipt_prefix', 'auto_issue_receipt'];
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = trim((string) $data[$key]);
            if ($key === 'payment_mode' && !in_array($value, ['manual', 'online', 'both'], true)) {
                $value = 'manual';
            }
            \app\models\PaymentSetting::put($key, $value);
        }

        ActivityLog::log('payments.settings', 'Payment settings updated', 'settings', 0);
        session()->setFlash('success', 'Payment settings saved.');
        redirect('/manage/payment-settings');
    }

    /* -------------------------------------------- acceptance review */

    public function acceptanceLetters()
    {
        $this->denyUnlessAllowed('placements');
        $status = (string) ($_GET['status'] ?? 'uploaded');
        $where = in_array($status, ['uploaded', 'approved', 'rejected'], true) ? 'WHERE a.status = ?' : 'WHERE 1 = 1';
        $params = $where === 'WHERE a.status = ?' ? [$status] : [];

        $rows = db()->fetchAll(
            'SELECT a.*, u.first_name, u.middle_name, u.last_name, u.username
             FROM acceptance_letters a LEFT JOIN users u ON u.id = a.user_id
             ' . $where . ' ORDER BY a.id DESC LIMIT 200',
            $params
        );

        return $this->render('manage/acceptance', [
            'title' => 'Acceptance letters',
            'heading' => 'Acceptance letters',
            'subheading' => \app\services\AcceptancePolicy::isAuto()
                ? 'Letters are approved as soon as they are uploaded. Open any file to audit it.'
                : 'Verify the letter the student downloaded from their industry.',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerAccSettings\')" class="cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">Acceptance settings</button>',
            'rows' => $rows,
            'status' => $status,
            'mode' => \app\services\AcceptancePolicy::mode(),
        ]);
    }

    /** Save the acceptance-letter handling mode from the page's settings modal. */
    public function saveAcceptanceSettings(Request $request)
    {
        $this->denyUnlessAllowed('placements');
        $data = $request->getBody();
        $mode = (string) ($data['acceptance_approval_mode'] ?? '');
        if (!in_array($mode, [\app\services\AcceptancePolicy::MODE_AUTO, \app\services\AcceptancePolicy::MODE_MANUAL], true)) {
            session()->setFlash('error', 'Choose either auto or manual handling.');
            redirect('/manage/acceptance');
        }

        \app\models\SiwesSetting::put('acceptance_approval_mode', $mode);
        \app\models\SiwesSetting::forget();
        $changed = \app\services\AcceptancePolicy::syncMode($mode);

        ActivityLog::log('acceptance.settings', 'Acceptance letters set to ' . $mode . ' handling', 'settings', 0);
        session()->setFlash(
            'success',
            'Acceptance letters are now ' . ($mode === 'auto' ? 'auto-approved on upload' : 'verified manually by the office')
            . ($changed > 0 ? ' — ' . $changed . ' existing letter' . ($changed === 1 ? '' : 's') . ' updated.' : '.')
        );
        redirect('/manage/acceptance');
    }

    /** Stream a letter to the office (inline preview). */
    public function acceptanceFile(Request $request, string $id)
    {
        $this->denyUnlessAllowed('placements');
        $row = \app\models\AcceptanceLetter::find((int) $id);
        $path = $row ? \app\services\Letterhead::root() . '/' . ltrim((string) $row->file_path, '/') : null;
        if ($path === null || !is_file($path)) {
            session()->setFlash('error', 'That file is no longer available.');
            redirect('/manage/acceptance');
        }

        header('Content-Type: ' . ($row->mime_type ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . \app\services\AcceptanceService::adminFileName($row) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** Download a letter with its student-derived name. */
    public function acceptanceDownload(Request $request, string $id)
    {
        $this->denyUnlessAllowed('placements');
        $row = \app\models\AcceptanceLetter::find((int) $id);
        $path = $row ? \app\services\Letterhead::root() . '/' . ltrim((string) $row->file_path, '/') : null;
        if ($path === null || !is_file($path)) {
            session()->setFlash('error', 'That file is no longer available.');
            redirect('/manage/acceptance');
        }

        $name = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', \app\services\AcceptanceService::adminFileName($row));
        header('Content-Type: ' . ($row->mime_type ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** Replace a wrong upload; the old file is archived, not deleted. */
    public function replaceAcceptance(Request $request, string $id)
    {
        $this->denyUnlessAllowed('placements');
        \app\services\AcceptanceService::replaceFile((int) $id, $_FILES['document'] ?? [], $this->admin()->id);
        session()->setFlash('success', 'The letter was replaced. The previous file was moved to the archive folder.');
        redirect('/manage/acceptance');
    }

    /** Rename every legacy acc_<id>_<random> file from the student's details. */
    public function renameAcceptanceFiles(Request $request)
    {
        $this->denyUnlessAllowed('placements');
        $report = \app\services\AcceptanceService::backfillFileNames();
        session()->setFlash(
            $report['errors'] > 0 ? 'error' : 'success',
            $report['moved'] . ' file(s) renamed from student details'
            . ($report['skipped'] > 0 ? ', ' . $report['skipped'] . ' already named or missing' : '')
            . ($report['errors'] > 0 ? ', ' . $report['errors'] . ' failed — check folder permissions' : '') . '.'
        );
        redirect('/manage/acceptance?status=all');
    }

    public function reviewAcceptance(Request $request, string $id)
    {
        $this->denyUnlessAllowed('placements');
        $data = $request->getBody();
        $approve = ($data['decision'] ?? '') === 'approve';

        \app\services\AcceptanceService::review((int) $id, $approve, trim((string) ($data['note'] ?? '')) ?: null, $this->admin()->id);
        session()->setFlash('success', 'Acceptance letter ' . ($approve ? 'approved' : 'rejected') . '.');
        redirect('/manage/acceptance?status=' . ($approve ? 'approved' : 'rejected'));
    }

    /* -------------------------------------------------- receipts */

    public function receipts()
    {
        $this->denyUnlessAllowed('payments.view');

        $receipts = db()->fetchAll(
            'SELECT r.*, u.first_name, u.middle_name, u.last_name, u.username
             FROM payment_receipts r LEFT JOIN users u ON u.id = r.user_id
             ORDER BY r.id DESC LIMIT 300'
        );

        // Confirmed payments without a receipt yet — the office can issue one.
        $pending = db()->fetchAll(
            "SELECT p.*, u.first_name, u.middle_name, u.last_name, u.username
             FROM payments p LEFT JOIN users u ON u.id = p.user_id
             WHERE p.status = ?
               AND NOT EXISTS (SELECT 1 FROM payment_receipts r WHERE r.payment_id = p.id)
             ORDER BY p.id DESC LIMIT 100",
            [Payment::STATUS_CONFIRMED]
        );

        return $this->render('manage/receipts', [
            'title' => 'Payment receipts',
            'heading' => 'Payment receipts',
            'subheading' => 'Every confirmed payment and its receipt',
            'actions' => '<a href="/manage/payments" class="rounded-xl border border-line bg-white px-4 py-2.5 text-[12.5px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">Go to payments</a>',
            'receipts' => $receipts,
            'pending' => $pending,
        ]);
    }

    /** Issue a receipt for a confirmed payment (POST from the receipts page). */
    public function issueReceipt(Request $request)
    {
        $this->denyUnlessAllowed('payments.view');
        $payment = Payment::find((int) ($request->getBody()['payment_id'] ?? 0));
        if ($payment && $payment->status === Payment::STATUS_CONFIRMED) {
            \app\models\PaymentReceipt::issueFor($payment, $this->admin()->id);
            session()->setFlash('success', 'Receipt issued for ' . $payment->payment_number . '.');
        } else {
            session()->setFlash('error', 'Only a confirmed payment can be receipted.');
        }
        redirect('/manage/receipts');
    }

    public function downloadReceipt(Request $request, string $id)
    {
        $this->denyUnlessAllowed('payments.view');
        $row = \app\models\PaymentReceipt::find((int) $id);
        if (!$row) {
            session()->setFlash('error', 'Receipt not found.');
            redirect('/manage/receipts');
        }
        $student = User::find((int) $row->user_id);
        if (!$student) {
            redirect('/manage/receipts');
        }
        $payment = $row->payment_id ? Payment::find((int) $row->payment_id) : null;
        \app\services\ReceiptService::download($row, $student, $payment);
    }

    /* ------------------------------------------------ certificates */

    public function certificates()
    {
        $this->denyUnlessAllowed('documents');

        $rows = db()->fetchAll(
            'SELECT c.*, u.first_name, u.middle_name, u.last_name, u.username
             FROM certificate_registry c LEFT JOIN users u ON u.id = c.user_id
             ORDER BY c.id DESC LIMIT 300'
        );

        $students = db()->fetchAll(
            "SELECT id, first_name, middle_name, last_name, username FROM users
             WHERE account_type = 'student' AND status = 1 ORDER BY first_name, last_name"
        );

        return $this->render('manage/certificates', [
            'title' => 'Certificates',
            'heading' => 'Certificates of completion',
            'subheading' => 'Issue, download and revoke SIWES completion certificates',
            'rows' => $rows,
            'students' => $students,
        ]);
    }

    public function issueCertificate(Request $request)
    {
        $this->denyUnlessAllowed('documents');
        $data = $request->getBody();

        $student = User::find((int) ($data['user_id'] ?? 0));
        if (!$student) {
            throw new ValidationException(['user_id' => ['Choose a student.']]);
        }
        $session = trim((string) ($data['session'] ?? '')) ?: WorkflowService::session();
        $placement = WorkflowService::activePlacement($student->id);

        $cert = \app\services\CertificateService::issue($student, $placement, $session, $this->admin()->id);
        session()->setFlash('success', 'Certificate ' . $cert->certificate_number . ' issued.');
        redirect('/manage/certificates');
    }

    public function downloadCertificate(Request $request, string $id)
    {
        $this->denyUnlessAllowed('documents');
        $cert = \app\models\CertificateRegistry::find((int) $id);
        $student = $cert ? User::find((int) $cert->user_id) : null;
        if (!$cert || !$student) {
            redirect('/manage/certificates');
        }
        \app\services\CertificateService::download($cert, $student);
    }

    public function revokeCertificate(Request $request, string $id)
    {
        $this->denyUnlessAllowed('documents');
        $reason = trim((string) ($request->getBody()['reason'] ?? '')) ?: 'Revoked by the SIWES office.';
        \app\services\CertificateService::revoke((int) $id, $reason, $this->admin()->id);
        session()->setFlash('success', 'Certificate revoked.');
        redirect('/manage/certificates');
    }

    /* --------------------------------------- industrial partners list */

    public function industryPartners()
    {
        $this->denyUnlessAllowed('placements');
        $rows = db()->fetchAll('SELECT * FROM organizations ORDER BY name');

        return $this->render('manage/industry-partners', [
            'title' => 'Industry partners',
            'heading' => 'Industry partners',
            'subheading' => 'The list students pick from when sending letters',
            'actions' => '<button type="button" onclick="acuOpenDrawer(\'acuDrawerPartner\')" class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">+ Add partner</button>',
            'rows' => $rows,
        ]);
    }

    public function saveIndustryPartner(Request $request)
    {
        $this->denyUnlessAllowed('placements');
        $data = $request->getBody();
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new ValidationException(['name' => ['Enter the organisation name.']]);
        }

        $model = !empty($data['id']) ? \app\models\IndustryPartner::find((int) $data['id']) : new \app\models\IndustryPartner();
        if (!$model) {
            $model = new \app\models\IndustryPartner();
        }
        $model->name = $name;
        $model->contact_person = trim((string) ($data['contact_person'] ?? '')) ?: null;
        $model->email = strtolower(trim((string) ($data['email'] ?? ''))) ?: null;
        $model->phone = trim((string) ($data['phone'] ?? '')) ?: null;
        $model->city = trim((string) ($data['city'] ?? '')) ?: null;
        $model->state = trim((string) ($data['state'] ?? '')) ?: null;
        $model->address = trim((string) ($data['address'] ?? '')) ?: null;
        $model->status = !empty($data['status']) ? 1 : 0;
        $model->save();

        session()->setFlash('success', 'Industry partner saved.');
        redirect('/manage/industry-partners');
    }

    public function deleteIndustryPartner(Request $request, string $id)
    {
        $this->denyUnlessAllowed('placements');
        db()->query('DELETE FROM organizations WHERE id = ?', [(int) $id]);
        session()->setFlash('success', 'Industry partner removed.');
        redirect('/manage/industry-partners');
    }
}
