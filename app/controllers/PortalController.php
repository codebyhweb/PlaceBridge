<?php

namespace app\controllers;

use app\models\AcceptanceLetter;
use app\models\ActivityLog;
use app\models\AttachmentLetter;
use app\models\Clearance;
use app\models\DefenceSchedule;
use app\models\MonitoringLog;
use app\models\Payment;
use app\models\Placement;
use app\models\Program;
use app\models\Report;
use app\models\User;
use app\models\Visit;
use app\services\RichText;
use app\services\WorkflowService;
use core\AuthGuard;
use core\Controller;
use core\Request;
use core\ValidationException;

/**
 * The student-facing SIWES workflow (steps 2 through 9).
 */
class PortalController extends Controller
{
    public function __construct()
    {
        $this->layout = 'app';
    }

    private function user(): User
    {
        $user = AuthGuard::user();
        if (!$user) {
            redirect('/login');
        }

        // First-login gate: only the biodata form stands between a new student
        // and the portal. Everything else is unlocked by payment.
        $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
        if ($user->needsBiodata() && $path !== '/portal/biodata') {
            redirect('/portal/biodata');
        }

        // Enrolment gate: a student must belong to a programme for the current
        // session before anything else opens, otherwise their records have no
        // programme to report against.
        $enrolPaths = ['/portal/enrol', '/portal/biodata', '/logout'];
        if (!in_array((string) $path, $enrolPaths, true) && !self::isEnrolled($user)) {
            session()->setFlash('error', 'Choose your session and programme to continue.');
            redirect('/portal/enrol');
        }

        // Details are free to submit; the acceptance letter is collected later.
        // Payment is the key to the practical side of the programme, so it is
        // the ONLY thing gated on a confirmed payment.
        $needsPayment = [
            '/portal/documents', '/portal/placement', '/portal/monitoring',
            '/portal/attendance', '/portal/report', '/portal/defence',
        ];
        $paid = WorkflowService::hasConfirmedPayment($user->id);
        foreach ($needsPayment as $prefix) {
            if (($path === $prefix || str_starts_with((string) $path, $prefix . '/')) && !$paid) {
                session()->setFlash('error', 'Pay for your SIWES logbook first to unlock this section.');
                redirect('/portal/payment');
            }
        }

        return $user;
    }

    private function guard(): void
    {
        if (!AuthGuard::check()) {
            redirect('/login');
        }
    }

    /* ----------------------------------------------------- enrolment */

    /**
     * A student is enrolled once they hold a session record that points at a
     * programme for the current academic session.
     */
    private static function isEnrolled(User $user): bool
    {
        try {
            $session = \app\models\AcademicSession::current();
            if (!$session) {
                return true; // No sessions configured — nothing to be enrolled in.
            }
            $row = \app\models\StudentSession::forUserSession((int) $user->id, (int) $session['id']);
            if (!$row || empty($row['program_id'])) {
                return false;
            }
            // A programme row must still exist and be active.
            $program = \app\models\Program::find((int) $row['program_id']);
            return $program !== null && (int) $program->status === 1;
        } catch (\Throwable $e) {
            return true; // Never lock a student out because of a query error.
        }
    }

    /** Programme kind code (SIWES/IT/…) for the student's current enrolment. */
    public static function currentProgrammeCode(User $user): string
    {
        try {
            $session = \app\models\AcademicSession::current();
            if ($session) {
                $row = \app\models\StudentSession::forUserSession((int) $user->id, (int) $session['id']);
                if ($row && !empty($row['program_id'])) {
                    $program = \app\models\Program::find((int) $row['program_id']);
                    if ($program) {
                        return \app\services\ProgrammeSettings::normalize((string) $program->type);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall through.
        }
        return \app\services\ProgrammeSettings::forUser($user);
    }

    /** The first-login screen where a student picks their session and programme. */
    public function enrol()
    {
        $user = AuthGuard::user();
        if (!$user) {
            redirect('/login');
        }
        if (self::isEnrolled($user)) {
            redirect('/portal');
        }

        // Onboarding happens before the portal chrome exists.
        $this->layout = 'auth';

        return $this->render('portal/enrol', [
            'title' => 'Choose your programme',
            'heading' => 'Choose your programme',
            'subheading' => 'Select the session and programme you are running this year',
            'authCardWidth' => 'max-w-[640px]',
            'user' => $user,
            'sessions' => \app\models\AcademicSession::allSessions(),
            'currentSession' => \app\models\AcademicSession::currentName(),
            'programmes' => \app\services\ProgrammeSettings::programmes(),
            'currentProgramme' => \app\services\ProgrammeSettings::forUser($user),
            'levels' => ['100', '200', '300', '400', '500', '600'],
            'departments' => \app\models\Department::active(),
        ]);
    }

    /** Save the student's session + programme choice. */
    public function saveEnrol(Request $request)
    {
        $user = AuthGuard::user();
        if (!$user) {
            redirect('/login');
        }

        $data = $request->getBody();
        $sessionName = trim((string) ($data['session'] ?? ''));
        $programme = \app\services\ProgrammeSettings::normalize((string) ($data['programme'] ?? ''));
        $level = trim((string) ($data['level'] ?? '')) ?: (string) ($user->level ?? '');
        $deptId = (int) ($data['department_id'] ?? 0) ?: (int) ($user->department_id ?? 0);

        $errors = [];
        if (!\app\models\AcademicSession::exists($sessionName)) {
            $errors['session'][] = 'Choose a valid academic session.';
        }
        $kind = \app\models\ProgramKind::findByCode($programme);
        $isSiwes = $programme === \app\services\ProgrammeSettings::DEFAULT_CODE;
        if (!$isSiwes && !$kind) {
            $errors['programme'][] = 'Choose a valid programme.';
        } elseif (!$isSiwes && (int) ($kind['status'] ?? 0) !== 1) {
            $errors['programme'][] = 'That programme is not open for enrolment yet.';
        }
        if ($level === '') {
            $errors['level'][] = 'Select your level.';
        }
        if ($deptId <= 0) {
            $errors['department_id'][] = 'Select your department.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Find (or create) the programs row for this department/level/type.
        $programId = null;
        $row = db()->fetchOne(
            'SELECT id FROM programs WHERE department_id = ? AND level = ? AND UPPER(type) = ? LIMIT 1',
            [$deptId, $level, $programme]
        );
        if ($row) {
            $programId = (int) $row['id'];
            db()->query('UPDATE programs SET status = 1, updated_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $programId]);
        } else {
            $duration = $isSiwes ? 6 : max(1, (int) ($kind['duration_months'] ?? 6));
            $model = new \app\models\Program();
            $model->department_id = $deptId;
            $model->level = $level;
            $model->type = $programme;
            $model->duration_months = $duration;
            $model->session = $sessionName;
            $model->status = 1;
            $model->save();
            $programId = (int) $model->id;
        }

        // Keep the student's own profile in step.
        $user->program_id = $programId;
        $user->level = $level;
        $user->department_id = $deptId;
        $user->save();

        // One enrolment record per session.
        $session = \app\models\AcademicSession::findByName($sessionName);
        $existing = $session
            ? \app\models\StudentSession::forUserSession((int) $user->id, (int) $session['id'])
            : null;
        if ($existing) {
            db()->query(
                'UPDATE student_sessions SET program_id = ?, level = ?, department_id = ?, updated_at = ? WHERE id = ?',
                [$programId, $level, $deptId, date('Y-m-d H:i:s'), (int) $existing['id']]
            );
        } else {
            $result = \app\models\StudentSession::enrol(
                (int) $user->id,
                $sessionName,
                ['level' => $level, 'department_id' => $deptId, 'program_id' => $programId],
                null
            );
            if (!$result['ok']) {
                throw new ValidationException(['session' => [$result['reason'] ?? 'Could not save your enrolment.']]);
            }
        }

        ActivityLog::log(
            'student.enrolled',
            $user->fullName() . ' enrolled for ' . $sessionName . ' on ' . $programme,
            'student',
            (int) $user->id
        );
        session()->setFlash('success', 'You are enrolled for ' . $sessionName . ' on ' . $programme . '.');
        redirect('/portal');
    }

    /* ------------------------------------------------------ overview */

    public function biodata()
    {
        $user = AuthGuard::user();
        if (!$user) {
            redirect('/login');
        }
        if (!$user->needsBiodata()) {
            redirect('/portal');
        }

        // First-login onboarding uses the centred auth screen (it runs before the
        // student has entered the portal proper), not the full app chrome.
        $this->layout = 'auth';

        return $this->render('portal/biodata', [
            'title' => 'Complete your biodata',
            'heading' => 'Complete your biodata',
            'subheading' => 'One quick step before you start your SIWES record',
            'authCardWidth' => 'max-w-[720px]',
            'user' => $user,
            'departments' => \app\models\Department::active(),
            'levels' => ['100', '200', '300', '400', '500', '600'],
        ]);
    }

    public function saveBiodata(Request $request)
    {
        $user = AuthGuard::user();
        if (!$user) {
            redirect('/login');
        }

        $data = $request->getBody();

        $first  = trim((string) ($data['first_name'] ?? ''));
        $middle = trim((string) ($data['middle_name'] ?? ''));
        $last   = trim((string) ($data['last_name'] ?? ''));
        $email  = strtolower(trim((string) ($data['email'] ?? '')));
        $phone  = trim((string) ($data['phone'] ?? ''));
        $matric = trim((string) ($data['matric_no'] ?? ''));
        $deptId = (int) ($data['department_id'] ?? 0);
        $level  = trim((string) ($data['level'] ?? ''));

        $errors = [];
        if ($first === '') {
            $errors['first_name'][] = 'Enter your first name.';
        }
        if ($last === '') {
            $errors['last_name'][] = 'Enter your last name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'][] = 'Enter a valid email address.';
        } else {
            $clash = User::findOne(['email' => $email]);
            if ($clash && (int) $clash->id !== (int) $user->id) {
                $errors['email'][] = 'That email is already used by another account.';
            }
        }
        if ($phone === '') {
            $errors['phone'][] = 'Enter your phone number.';
        }
        if ($matric === '') {
            $errors['matric_no'][] = 'Enter your matriculation number.';
        } else {
            $clash = User::findOne(['username' => $matric]);
            if ($clash && (int) $clash->id !== (int) $user->id) {
                $errors['matric_no'][] = 'That matric number is already registered.';
            }
        }
        if ($deptId <= 0) {
            $errors['department_id'][] = 'Select your department.';
        }
        if ($level === '') {
            $errors['level'][] = 'Select your level.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $dept = \app\models\Department::findOne(['id' => $deptId]);
        $programId = db()->fetchOne(
            'SELECT id FROM programs WHERE department_id = ? AND level = ? AND status = 1 LIMIT 1',
            [$deptId, $level]
        )['id'] ?? null;

        // Optional passport photograph (JPG/PNG, max 2 MB).
        $passport = $_FILES['passport'] ?? null;
        $newPassport = null;
        if ($passport && ($passport['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string) $passport['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                throw new ValidationException(['passport' => ['Passport photograph must be a JPG or PNG image.']]);
            }
            if (((int) $passport['size']) > 2 * 1024 * 1024) {
                throw new ValidationException(['passport' => ['Passport photograph must be 2 MB or smaller.']]);
            }
            $dir = \core\Application::$ROOT_DIR . '/storage/uploads/passports';
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new ValidationException(['passport' => ['The upload folder could not be created.']]);
            }
            $stored = 'pp_' . $user->id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (move_uploaded_file((string) $passport['tmp_name'], $dir . '/' . $stored)) {
                $newPassport = 'storage/uploads/passports/' . $stored;
            }
        }

        $user->first_name  = $first;
        $user->middle_name = $middle !== '' ? $middle : null;
        $user->last_name   = $last;
        $user->email       = $email;
        $user->phone       = $phone;
        $user->username    = $matric;
        $user->matric_number = $matric;
        $user->department_id = $deptId;
        $user->program_id  = $programId ? (int) $programId : $user->program_id;
        $user->faculty     = $dept ? $dept->faculty : $user->faculty;
        $user->level       = $level;
        if ($dept) {
            $user->programme_name = (string) $dept->name;
        }
        if ($newPassport !== null) {
            $user->passport_path = $newPassport;
        }
        $user->profile_completed_at = date('Y-m-d H:i:s');
        $user->save();

        ActivityLog::log('student.biodata', $user->fullName() . ' completed biodata', 'student', $user->id);
        session()->setFlash('success', 'Your details were saved. Next, request an attachment letter.');
        redirect('/portal/letters');
    }

    /* --------------------------------------------------- profile / passport */

    /** Profile page: identity details plus passport photograph. */
    public function profile()
    {
        $user = $this->user();

        return $this->render('portal/profile', [
            'title' => 'My profile',
            'heading' => 'My profile',
            'subheading' => 'Your details and passport photograph',
            'user' => $user,
            'programme' => \app\services\ProgrammeSettings::forUser($user),
            // The card below shows the photo, so the header avatar is redundant.
            'hidePageAvatar' => true,
            // Name/matric/department are already in the card — no need to repeat
            // them under the page title.
            'hidePageMeta' => true,
        ]);
    }

    /** Upload or replace the passport photograph from the profile page. */
    public function uploadPassport(Request $request)
    {
        $user = $this->user();
        $checked = self::storePassport($user, $_FILES['passport'] ?? null);
        if (!$checked['ok']) {
            session()->setFlash('error', $checked['error']);
            redirect('/portal/profile');
        }
        $stored = $checked['path'];

        // Remove the previous photograph so the folder does not accumulate files.
        $old = $user->passportPath();
        $user->passport_path = $stored;
        $user->save();

        if ($old !== null && $old !== $stored) {
            $abs = \core\Application::$ROOT_DIR . '/' . ltrim($old, '/');
            if (is_file($abs) && str_contains(str_replace('\\', '/', $abs), '/storage/uploads/passports/')) {
                @unlink($abs);
            }
        }

        ActivityLog::log('student.passport', $user->fullName() . ' updated their passport photograph', 'student', (int) $user->id);
        session()->setFlash('success', 'Passport photograph updated.');
        redirect('/portal/profile');
    }

    /** Delete the passport photograph (falls back to initials). */
    public function removePassport(Request $request)
    {
        $user = $this->user();
        $old = $user->passportPath();
        if ($old !== null) {
            $abs = \core\Application::$ROOT_DIR . '/' . ltrim($old, '/');
            if (is_file($abs) && str_contains(str_replace('\\', '/', $abs), '/storage/uploads/passports/')) {
                @unlink($abs);
            }
        }
        $user->passport_path = null;
        $user->save();

        session()->setFlash('success', 'Passport photograph removed.');
        redirect('/portal/profile');
    }

    /**
     * Stream the signed-in student's own passport photograph.
     *
     * Serving it through the app (rather than linking straight at
     * storage/uploads/...) means the image works even when the production host
     * blocks dot-directories or has a document root that does not expose
     * /storage. The path is checked against the session user, so one student
     * cannot read another's photograph by guessing the file name.
     */
    public function passportImage(Request $request)
    {
        $user = AuthGuard::user();
        if (!$user) {
            redirect('/login');
        }

        $relative = $user->passportPath();
        if ($relative === null) {
            http_response_code(404);
            exit;
        }

        $abs = \core\Application::$ROOT_DIR . '/' . ltrim($relative, '/');
        // Defence in depth: the resolved path must stay inside the passports folder.
        $real = realpath($abs);
        $root = realpath(\core\Application::$ROOT_DIR . '/storage/uploads/passports');
        if ($real === false || $root === false || !str_starts_with(str_replace('\\', '/', $real), str_replace('\\', '/', $root))) {
            http_response_code(404);
            exit;
        }

        $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $mime = $types[$ext] ?? 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($real));
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="passport.' . $ext . '"');
        readfile($real);
        exit;
    }

    /**
     * Validate and store one passport file for a user.
     *
     * Every check the browser performs is repeated here — a client cannot be
     * trusted, so an invalid or oversized file never reaches the disk.
     *
     * @return array{ok: bool, path?: string, error?: string}
     */
    private static function storePassport(User $user, ?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No photograph was selected.'];
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $reason = in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'The image is larger than the server allows. Use one under 2 MB.'
                : 'The upload did not complete. Try again.';
            return ['ok' => false, 'error' => $reason];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['ok' => false, 'error' => 'That file is empty. Choose another photo.'];
        }
        if ($size > 2 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'That image is ' . number_format($size / 1048576, 1) . ' MB. Use one under 2 MB.'];
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return ['ok' => false, 'error' => 'Passport photographs must be a JPG or PNG image.'];
        }

        // Trust the file's own bytes, not the name or the browser-supplied type.
        $info = @getimagesize((string) ($file['tmp_name'] ?? ''));
        $allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
        if (!$info || !isset($allowedTypes[$info[2]])) {
            return ['ok' => false, 'error' => 'That file is not a readable JPG or PNG image.'];
        }
        $ext = $allowedTypes[$info[2]];

        $dir = \core\Application::$ROOT_DIR . '/storage/uploads/passports';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => 'The upload folder could not be created. Contact the SIWES office.'];
        }
        if (!is_writable($dir)) {
            return ['ok' => false, 'error' => 'The upload folder is not writable. Contact the SIWES office.'];
        }

        $stored = 'pp_' . $user->id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            return ['ok' => false, 'error' => 'The image could not be saved. Try again.'];
        }

        return ['ok' => true, 'path' => 'storage/uploads/passports/' . $stored];
    }

    /* ------------------------------------------------ acceptance letter */

    public function acceptance()    {
        $user = $this->user();

        return $this->render('portal/acceptance', [
            'title' => 'Acceptance letter',
            'heading' => 'Upload your acceptance letter',
            'subheading' => 'Download the letter from the industry that accepted you, then upload it here',
            'rows' => AcceptanceLetter::forUser($user->id),
            'user' => $user,
            'letters' => AttachmentLetter::forUser($user->id),
            'approved' => \app\services\AcceptanceService::downloadableFor($user->id),
        ]);
    }

    public function uploadAcceptance(Request $request)
    {
        $user = $this->user();
        $body = $request->getBody();

        $organisation = trim((string) ($body['organisation_name'] ?? ''));
        if ($organisation === '__other') {
            $organisation = trim((string) ($body['organisation_other'] ?? ''));
        }

        try {
            \app\services\AcceptanceService::submit($user, $organisation, $_FILES['document'] ?? null, (string) ($body['letter_date'] ?? ''));
        } catch (ValidationException $e) {
            throw $e;
        }

        session()->setFlash(
            'success',
            \app\services\AcceptancePolicy::isAuto(self::currentProgrammeCode($user))
                ? 'Acceptance letter uploaded and accepted. Your practical sections are unlocked.'
                : 'Acceptance letter uploaded. The SIWES office will verify it and unlock your practical sections.'
        );
        redirect('/portal/acceptance');
    }

    public function viewAcceptance(Request $request, string $id)
    {
        $user = $this->user();
        $row = AcceptanceLetter::find((int) $id);
        if (!$row || (int) $row->user_id !== (int) $user->id) {
            redirect('/portal/acceptance');
        }

        $path = \core\Application::$ROOT_DIR . '/' . ltrim((string) $row->file_path, '/');
        if (!is_file($path)) {
            session()->setFlash('error', 'That file is no longer available.');
            redirect('/portal/acceptance');
        }

        header('Content-Type: ' . ($row->mime_type ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename((string) $row->original_name) . '"');
        readfile($path);
        exit;
    }

    public function downloadAcceptance(Request $request, string $id)
    {
        $user = $this->user();
        $row = AcceptanceLetter::find((int) $id);
        if (!$row || (int) $row->user_id !== (int) $user->id) {
            session()->setFlash('error', 'Acceptance letter not found.');
            redirect('/portal/acceptance');
        }

        $path = \core\Application::$ROOT_DIR . '/' . ltrim((string) $row->file_path, '/');
        if (!is_file($path)) {
            session()->setFlash('error', 'That file is no longer available.');
            redirect('/portal/acceptance');
        }

        $name = \app\services\AcceptanceService::adminFileName($row);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        // PDFs are passed through as downloaded files; images are wrapped in an A4 PDF.
        if ($ext === 'pdf') {
            header('Content-Type: application/pdf');
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            header('Content-Type: ' . ($row->mime_type ?: 'image/' . ($ext === 'png' ? 'png' : 'jpeg')));
        } else {
            header('Content-Type: application/octet-stream');
        }
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $name) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function deleteAcceptance(Request $request, string $id)
    {
        $user = $this->user();
        $row = AcceptanceLetter::find((int) $id);
        if ($row && (int) $row->user_id === (int) $user->id) {
            $path = \core\Application::$ROOT_DIR . '/' . ltrim((string) $row->file_path, '/');
            if (is_file($path)) {
                @unlink($path);
            }
            db()->query('DELETE FROM acceptance_letters WHERE id = ?', [(int) $row->id]);
            session()->setFlash('success', 'Acceptance letter removed.');
        }
        redirect('/portal/acceptance');
    }

    /* ------------------------------------------------ attachment letters */

    public function letters()
    {
        $user = $this->user();

        return $this->render('portal/letters', [
            'title' => 'Attachment letters',
            'heading' => 'Request for industrial attachment',
            'subheading' => 'Print one letter per organisation — you may address several industries at once',
            'letters' => AttachmentLetter::forUser($user->id),
            'user' => $user,
            'partners' => \app\models\IndustryPartner::eligible(),
        ]);
    }

    /**
     * Create one attachment letter per industry. Accepts either curated partners
     * (partner_ids[]) or typed lines (industries, one per line).
     */
    public function saveLetter(Request $request)
    {
        $user = $this->user();
        $data = $request->getBody();

        $industries = \app\services\LetterService::parseBatchInput($data);
        $created = \app\services\LetterService::createMany($user, $industries);

        if (count($created) === 1) {
            session()->setFlash('success', 'Letter created. You can view and print it.');
            redirect('/portal/letters/' . $created[0]->uuid);
        }

        session()->setFlash('success', count($created) . ' letters created. Review each one below.');
        redirect('/portal/letters');
    }

    public function viewLetter(Request $request, string $uuid)
    {
        $user = $this->user();
        $letter = AttachmentLetter::findByUuid($uuid);
        if (!$letter || (int) $letter->user_id !== (int) $user->id) {
            session()->setFlash('error', 'Letter not found.');
            redirect('/portal/letters');
        }

        // Opening the letter in the system generates it — that is the
        // application letter, so mark it without asking the student.
        $letter->markGenerated();

        return $this->render('portal/letter-view', [
            'title' => 'Attachment letter',
            'heading' => 'Your attachment letter',
            'subheading' => $letter->organisation_name,
            'letter' => $letter,
            'student' => $user,
        ]);
    }

    public function printLetter(Request $request, string $uuid)
    {
        $user = $this->user();
        $letter = AttachmentLetter::findByUuid($uuid);
        if (!$letter || (int) $letter->user_id !== (int) $user->id) {
            session()->setFlash('error', 'Letter not found.');
            redirect('/portal/letters');
        }

        $letter->markGenerated();

        echo \app\services\LetterRenderer::html($letter, $user);
        exit;
    }

    public function pdfLetter(Request $request, string $uuid)
    {
        // The PDF export was retired in favour of the print sheet.
        // Keep the URL working for old links/bookmarks.
        redirect('/portal/letters/' . rawurlencode($uuid) . '/print');
    }

    public function deleteLetter(Request $request, string $uuid)
    {
        $user = $this->user();
        $letter = AttachmentLetter::findByUuid($uuid);
        if ($letter && (int) $letter->user_id === (int) $user->id) {
            db()->query('DELETE FROM attachment_letters WHERE id = ?', [(int) $letter->id]);
            session()->setFlash('success', 'Letter deleted.');
        }
        redirect('/portal/letters');
    }

    public function dashboard()
    {
        $user = $this->user();
        $progress = WorkflowService::progressFor($user);
        $placement = WorkflowService::activePlacement($user->id);
        $nextStep = $this->nextStep($progress);

        return $this->render('portal/dashboard', [
            'title' => 'Dashboard',
            'heading' => 'SIWES dashboard',
            'subheading' => WorkflowService::session() . ' session',
            'progress' => $progress,
            'placement' => $placement,
            'nextStep' => $nextStep,
            'library' => \app\models\DocumentLibrary::forStudent(self::studentKindCode($user)),
        ]);
    }

    private function nextStep(array $progress): array
    {
        $order = [
            ['key' => 'submission', 'label' => 'Submit your details', 'href' => '/portal/clearance'],
            ['key' => 'payment', 'label' => 'Pay for your logbook', 'href' => '/portal/payment'],
            ['key' => 'clearance', 'label' => 'Await clearance approval', 'href' => '/portal/clearance'],
            ['key' => 'documents', 'label' => 'Collect your documents', 'href' => '/portal/documents'],
            ['key' => 'acceptance', 'label' => 'Upload your acceptance letter', 'href' => '/portal/acceptance'],
            ['key' => 'placement', 'label' => 'Record your placement', 'href' => '/portal/placement'],
            ['key' => 'visits', 'label' => 'Await an industrial visit', 'href' => '/portal/monitoring'],
            ['key' => 'defence', 'label' => 'Prepare for your defence', 'href' => '/portal/defence'],
            ['key' => 'report', 'label' => 'Submit your report', 'href' => '/portal/report'],
        ];

        foreach ($order as $step) {
            if (!($progress[$step['key']]['done'] ?? false)) {
                return $step;
            }
        }
        return ['key' => 'complete', 'label' => 'All requirements complete', 'href' => '/portal/report'];
    }

    /* ----------------------------------------------- step 2 details */

    public function clearance()
    {
        $user = $this->user();
        $existing = db()->fetchOne(
            'SELECT * FROM clearances WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$user->id]
        );

        return $this->render('portal/clearance', [
            'title' => 'My details',
            'heading' => 'Your details',
            'subheading' => 'Names, matric number and SIWES duration',
            'clearance' => $existing,
            'programs' => $user->department_id
                ? Program::getAll(['department_id' => $user->department_id])
                : [],
            'department' => $user->department(),
        ]);
    }

    public function submitClearance(Request $request)
    {
        $user = $this->user();
        WorkflowService::submitClearance($user, $request->getBody());
        session()->setFlash('success', 'Your details were submitted to the SIWES office.');
        redirect('/portal');
    }

    /* ----------------------------------------------- step 3 payment */

    public function payment()
    {
        $user = $this->user();
        $payment = db()->fetchOne(
            'SELECT * FROM payments WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$user->id]
        );
        $receipt = $payment ? \app\models\PaymentReceipt::forPayment((int) $payment['id']) : null;

        return $this->render('portal/payment', [
            'title' => 'Payment',
            'heading' => 'Logbook payment',
            'subheading' => 'Pay online or at the bursary — your receipt is available here once confirmed',
            'payment' => $payment,
            'draft' => WorkflowService::draftPayment(),
            'receipt' => $receipt,
            'onlineAllowed' => \app\services\PaystackService::enabled(),
            'fee' => WorkflowService::paymentAmount(),
        ]);
    }

    /**
     * Start a Paystack transaction for the logbook fee. A pending payment row is
     * created/kept, then the browser is redirected to Paystack's checkout.
     */
    public function payOnline(Request $request)
    {
        $user = $this->user();
        if (!\app\services\PaystackService::enabled()) {
            session()->setFlash('error', 'Online payment is currently unavailable. Pay at the bursary or contact the SIWES office.');
            redirect('/portal/payment');
        }
        if (WorkflowService::hasConfirmedPayment($user->id)) {
            session()->setFlash('success', 'Your payment is already confirmed.');
            redirect('/portal/payment');
        }

        $amount = WorkflowService::paymentAmount();
        if ($amount <= 0) {
            session()->setFlash('error', 'The SIWES office has not published the logbook fee yet.');
            redirect('/portal/payment');
        }

        $payment = db()->fetchOne(
            'SELECT * FROM payments WHERE user_id = ? AND status IN (?, ?) ORDER BY id DESC LIMIT 1',
            [$user->id, \app\models\Payment::STATUS_PENDING, \app\models\Payment::STATUS_AWAITING]
        );
        if (!$payment) {
            $clean = WorkflowService::draftPayment();
            $clean->user_id = $user->id;
            $clean->amount = $amount;
            $clean->items = json_encode([['name' => 'SIWES Logbook', 'amount' => $amount]]);
            $clean->save();
            $paymentId = (int) $clean->id;
        } else {
            $paymentId = (int) $payment['id'];
        }

        $reference = 'SIWES-PAY-' . $paymentId . '-' . time();
        $result = \app\services\PaystackService::initialize([
            'email' => $user->email,
            'amount' => (int) round($amount * 100),
            'reference' => $reference,
            'currency' => 'NGN',
            'callback_url' => \app\services\PaystackService::callbackUrl($reference),
            'metadata' => ['payment_id' => $paymentId, 'student' => $user->fullName()],
        ]);
        if (!($result['ok'] ?? false)) {
            session()->setFlash('error', (string) ($result['error'] ?? 'Could not start the online payment.'));
            redirect('/portal/payment');
        }

        $data = (array) ($result['data'] ?? []);
        db()->query(
            'UPDATE payments SET reference = ?, channel = ?, amount = ?, updated_at = ? WHERE id = ?',
            [$reference, 'paystack', $amount, date('Y-m-d H:i:s'), $paymentId]
        );
        ActivityLog::log('payment.online_started', 'Paystack checkout started for ' . $reference, 'payment', $paymentId);
        redirect((string) ($data['authorization_url'] ?? '/portal/payment'));
    }

    /** Paystack redirect-back handler: verify then confirm server-side. */
    public function payOnlineCallback(Request $request)
    {
        $user = $this->user();
        $reference = trim((string) ($_GET['reference'] ?? ''));
        if ($reference === '') {
            session()->setFlash('error', 'Missing payment reference.');
            redirect('/portal/payment');
        }

        $paymentRows = db()->fetchAll('SELECT * FROM payments WHERE user_id = ? AND reference = ? LIMIT 1', [$user->id, $reference]);
        $payment = $paymentRows[0] ?? null;
        if (!$payment) {
            session()->setFlash('error', 'That payment reference is not linked to your account.');
            redirect('/portal/payment');
        }
        if ($payment['status'] === \app\models\Payment::STATUS_CONFIRMED) {
            session()->setFlash('success', 'Payment already confirmed.');
            redirect('/portal/payment');
        }

        $verify = \app\services\PaystackService::verify($reference, (float) $payment['amount']);
        if (!($verify['ok'] ?? false)) {
            session()->setFlash('error', (string) ($verify['error'] ?? 'Payment could not be verified.'));
            redirect('/portal/payment');
        }

        $model = \app\models\Payment::find((int) $payment['id']);
        if ($model) {
            WorkflowService::confirmPayment($model, 0, true, 'Paid online via Paystack.');
            db()->query('UPDATE payments SET receipt_no = ? WHERE id = ?', ['PSK-' . substr($reference, -10), (int) $model->id]);
            \app\models\PaymentReceipt::issueFor($model, null);
            ActivityLog::log('payment.online_confirmed', 'Online payment ' . $reference . ' confirmed', 'payment', (int) $model->id);
        }

        session()->setFlash('success', 'Payment received. Your receipt is ready to download.');
        redirect('/portal/payment');
    }

    /** Download the receipt for one of the student's own payments. */
    public function receipt(Request $request, string $id)
    {
        $user = $this->user();
        $row = \app\models\PaymentReceipt::find((int) $id);
        if (!$row || (int) $row->user_id !== (int) $user->id) {
            session()->setFlash('error', 'Receipt not found.');
            redirect('/portal/payment');
        }
        $payment = $row->payment_id ? \app\models\Payment::find((int) $row->payment_id) : null;
        \app\services\ReceiptService::download($row, $user, $payment);
    }

    public function submitPayment(Request $request)
    {
        // Students do not record their own payment. The SIWES office records it
        // after the student pays online or over the counter and presents the
        // receipt. Keep the URL harmless for old links/bookmarks.
        session()->setFlash('success', 'Your payment is recorded by the SIWES office. Take your receipt to them for confirmation.');
        redirect('/portal/payment');
    }

    /* --------------------------------------------- step 4 documents */

    public function documents()
    {
        $user = $this->user();

        return $this->render('portal/documents', [
            'title' => 'Documents',
            'heading' => 'Documents',
            'subheading' => 'Everything the SIWES office has made available for you to download',
            'documents' => \app\models\DocumentLibrary::forStudent(self::studentKindCode($user)),
        ]);
    }

    /** Download one library document (only if it is assigned to this student). */
    public function downloadDocument(Request $request, string $uuid)
    {
        $user = $this->user();
        $allowed = false;
        foreach (\app\models\DocumentLibrary::forStudent(self::studentKindCode($user)) as $row) {
            if ((string) $row['uuid'] === $uuid) {
                $allowed = true;
                break;
            }
        }
        $doc = $allowed ? \app\models\DocumentLibrary::findByUuid($uuid) : null;
        if (!$doc || !\app\services\DocumentLibraryService::stream($doc, true)) {
            session()->setFlash('error', 'That document is not available.');
            redirect('/portal/documents');
        }
    }

    /**
     * The programme kind a student belongs to (SIWES/SWEP/IT/…). Falls back to
     * SIWES when the student's programme is not mapped to a library kind.
     */
    private static function studentKindCode(User $user): string
    {
        $type = strtoupper(trim((string) ($user->program()?->type ?? '')));
        $known = [];
        foreach (\app\models\ProgramKind::active() as $k) {
            $known[strtoupper((string) $k['code'])] = true;
        }
        if ($type !== '' && isset($known[$type])) {
            return $type;
        }
        return 'SIWES';
    }

    /* --------------------------------------------- step 5 placement */

    public function placement()
    {
        $user = $this->user();
        $placement = WorkflowService::activePlacement($user->id);
        $documents = (int) (db()->fetchOne(
            'SELECT COUNT(*) AS c FROM documents WHERE user_id = ?',
            [$user->id]
        )['c'] ?? 0);

        return $this->render('portal/placement', [
            'title' => 'Placement',
            'heading' => 'My placement',
            'subheading' => 'Where you are completing your SIWES',
            'placement' => $placement,
            'canStart' => $documents > 0,
            // The organisation is chosen from the request letters the student raised.
            'letters' => AttachmentLetter::forUser($user->id),
        ]);
    }

    public function savePlacement(Request $request)
    {
        $user = $this->user();
        $data = $request->getBody();
        $company = trim((string) ($data['company_name'] ?? ''));
        $start   = trim((string) ($data['start_date'] ?? ''));
        $end     = trim((string) ($data['end_date'] ?? ''));
        $supName = trim((string) ($data['supervisor_name'] ?? ''));
        $supMail = strtolower(trim((string) ($data['supervisor_email'] ?? '')));
        $supTel  = trim((string) ($data['supervisor_phone'] ?? ''));

        $errors = [];
        if ($company === '') {
            $errors['company_name'][] = 'Select the placement organisation from your request letters.';
        }

        // The industry supervisor is the organisation's contact for the
        // placement; there is no separate "contact person" any more.
        if ($supName === '') {
            $errors['supervisor_name'][] = 'Enter the name of your industry supervisor.';
        }
        if ($supMail !== '' && !filter_var($supMail, FILTER_VALIDATE_EMAIL)) {
            $errors['supervisor_email'][] = 'Enter a valid supervisor email address.';
        }

        $isDate = static fn (string $v): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
        if ($start === '') {
            $errors['start_date'][] = 'Enter the start date.';
        } elseif (!$isDate($start)) {
            $errors['start_date'][] = 'Enter a valid start date.';
        }
        if ($end === '') {
            $errors['end_date'][] = 'Enter the end date.';
        } elseif (!$isDate($end)) {
            $errors['end_date'][] = 'Enter a valid end date.';
        }
        if (!isset($errors['start_date']) && !isset($errors['end_date']) && $end < $start) {
            $errors['end_date'][] = 'The end date cannot be before the start date.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        // Keep one placement row per student: update it instead of stacking
        // duplicates every time the form is submitted.
        $placement = WorkflowService::activePlacement($user->id) ?? new Placement();
        $isNew = !$placement->id;
        $placement->user_id = $user->id;
        $placement->company_name = $company;
        $placement->company_address = trim((string) ($data['company_address'] ?? '')) ?: null;
        $placement->supervisor_name = $supName;
        $placement->supervisor_email = $supMail !== '' ? $supMail : null;
        $placement->supervisor_phone = $supTel !== '' ? $supTel : null;
        // Mirror the supervisor onto the legacy contact columns so older
        // reports/letters that read them still see a real person.
        $placement->company_contact_name = $supName;
        $placement->company_contact_phone = $supTel !== '' ? $supTel : null;
        $placement->company_contact_email = $supMail !== '' ? $supMail : null;
        $placement->start_date = $start;
        $placement->end_date = $end;
        if ($isNew) {
            $placement->status = Placement::STATUS_PENDING;
        }
        $placement->save();

        \app\models\ActivityLog::log(
            $isNew ? 'placement.submitted' : 'placement.updated',
            $user->fullName() . ($isNew ? ' submitted a placement at ' : ' updated their placement at ') . $company,
            'placement',
            $placement->id
        );
        session()->setFlash('success', $isNew ? 'Placement submitted for approval.' : 'Placement details updated.');
        redirect('/portal/placement');
    }

    /* --------------------------------------------- step 6 logbook */

    public function monitoring()
    {
        $user = $this->user();
        $placement = WorkflowService::activePlacement($user->id);

        // Read the page from $_GET directly: Request::getBody() re-filters with
        // filter_input(INPUT_GET), which returns null outside a real HTTP request
        // (and under some proxies), silently dropping a valid ?page=2.
        $pageParam = $_GET['page'] ?? 1;
        $page = max(1, (int) filter_var($pageParam, FILTER_SANITIZE_NUMBER_INT));
        $perPage = 10;

        $total = (int) (db()->fetchOne(
            'SELECT COUNT(*) AS c FROM monitoring_logs WHERE user_id = ?',
            [$user->id]
        )['c'] ?? 0);

        $logs = db()->fetchAll(
            'SELECT * FROM monitoring_logs WHERE user_id = ? ORDER BY week_no DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            [$user->id]
        );

        $nextWeek = 1;
        $latest = db()->fetchOne(
            'SELECT MAX(week_no) AS w FROM monitoring_logs WHERE user_id = ?',
            [$user->id]
        );
        if ($latest && $latest['w'] !== null) {
            $nextWeek = (int) $latest['w'] + 1;
        }

        return $this->render('portal/monitoring', [
            'title' => 'Logbook',
            'heading' => 'Logbook',
            'subheading' => 'Weekly entries reviewed by your supervisor',
            'placement' => $placement,
            'logs' => $logs,
            'nextWeek' => $nextWeek,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'error' => session()->getFlash('logbook_error'),
        ]);
    }

    /** Dedicated "add an entry" screen, separate from the entry list. */
    public function newLog()
    {
        $user = $this->user();
        $placement = WorkflowService::activePlacement($user->id);
        if (!$placement) {
            session()->setFlash('error', 'Record your placement before adding logbook entries.');
            redirect('/portal/placement');
        }

        $nextWeek = 1;
        $latest = db()->fetchOne(
            'SELECT MAX(week_no) AS w FROM monitoring_logs WHERE user_id = ?',
            [$user->id]
        );
        if ($latest && $latest['w'] !== null) {
            $nextWeek = (int) $latest['w'] + 1;
        }

        return $this->render('portal/monitoring-new', [
            'title' => 'New logbook entry',
            'heading' => 'New logbook entry',
            'subheading' => 'Week ' . $nextWeek . ' · reviewed by your supervisor',
            'nextWeek' => $nextWeek,
            'error' => session()->getFlash('logbook_error'),
        ]);
    }

    /** Read one entry in full (rendered rich text). */
    public function viewLog(Request $request, string $id)
    {
        $user = $this->user();
        $log = db()->fetchOne(
            'SELECT * FROM monitoring_logs WHERE id = ? AND user_id = ? LIMIT 1',
            [(int) $id, (int) $user->id]
        );
        if (!$log) {
            session()->setFlash('error', 'Logbook entry not found.');
            redirect('/portal/monitoring');
        }

        return $this->render('portal/monitoring-entry', [
            'title' => 'Week ' . (int) $log['week_no'] . ' entry',
            'heading' => 'Week ' . (int) $log['week_no'] . ' entry',
            'subheading' => (string) ($log['period'] ?? ''),
            'log' => $log,
            'canEdit' => \app\services\LogbookService::canEdit($log, self::currentProgrammeCode($user)),
        ]);
    }

    /** Edit an existing logbook entry (students may fix a mistake). */
    public function editLog(Request $request, string $id)
    {
        $user = $this->user();
        $log = db()->fetchOne(
            'SELECT * FROM monitoring_logs WHERE id = ? AND user_id = ? LIMIT 1',
            [(int) $id, (int) $user->id]
        );
        if (!$log) {
            session()->setFlash('error', 'Logbook entry not found.');
            redirect('/portal/monitoring');
        }
        if (!\app\services\LogbookService::canEdit($log, self::currentProgrammeCode($user))) {
            session()->setFlash('error', \app\services\LogbookService::editBlockReason());
            redirect('/portal/monitoring/log/' . (int) $log['id']);
        }

        return $this->render('portal/monitoring-edit', [
            'title' => 'Edit week ' . (int) $log['week_no'] . ' entry',
            'heading' => 'Edit week ' . (int) $log['week_no'] . ' entry',
            'subheading' => (string) ($log['period'] ?? ''),
            'log' => $log,
            'error' => session()->getFlash('logbook_error'),
        ]);
    }

    /** Save changes to an existing entry. */
    public function updateLog(Request $request, string $id)
    {
        $user = $this->user();
        $log = MonitoringLog::find((int) $id);
        if (!$log || (int) $log->user_id !== (int) $user->id) {
            session()->setFlash('error', 'Logbook entry not found.');
            redirect('/portal/monitoring');
        }
        if (!\app\services\LogbookService::canEdit($log, self::currentProgrammeCode($user))) {
            session()->setFlash('error', \app\services\LogbookService::editBlockReason());
            redirect('/portal/monitoring/log/' . (int) $log->id);
        }

        $data = $request->getBody();
        $content = RichText::clean((string) ($data['content'] ?? ''));
        $weekNo = max(1, (int) ($data['week_no'] ?? $log->week_no));
        $weekEnding = trim((string) ($data['week_ending'] ?? ''));
        $file = $_FILES['signed_page'] ?? null;
        $stored = $this->storeLogbookScan($user->id, $file, (int) $log->id);

        if ($content === '' && !$stored && !$log->hasAttachment()) {
            session()->setFlash('logbook_error', 'Describe the work you did this week or attach the signed logbook page.');
            redirect('/portal/monitoring/log/' . (int) $log->id . '/edit');
        }
        if (RichText::textLength($content) > RichText::MAX_CHARS) {
            session()->setFlash('logbook_error', 'Your entry is too long. Keep it under ' . number_format(RichText::MAX_CHARS) . ' characters.');
            redirect('/portal/monitoring/log/' . (int) $log->id . '/edit');
        }

        $log->week_no = $weekNo;
        $log->content = $content !== '' ? $content : null;
        $log->week_ending = preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekEnding) ? $weekEnding : null;
        if ($stored) {
            // Remove the previous scan before pointing at the new one.
            $old = (string) $log->attachment_path;
            if ($old !== '') {
                $oldAbs = \core\Application::$ROOT_DIR . '/' . ltrim($old, '/');
                if (is_file($oldAbs) && str_contains(str_replace('\\', '/', $oldAbs), '/storage/uploads/logbook/')) {
                    @unlink($oldAbs);
                }
            }
            $log->attachment_path = $stored['path'];
            $log->attachment_name = $stored['name'];
            $log->attachment_mime = $stored['mime'];
            $log->attachment_size = $stored['size'];
        }
        // A corrected entry still follows the configured approval flow. In auto
        // mode it is re-approved at once; manual mode sends it back for review
        // (unless the office had already approved it, which locks the entry).
        $programme = self::currentProgrammeCode($user);
        $log->status = \app\services\LogbookService::statusForSubmission($programme);
        $log->save();

        $auto = \app\services\LogbookService::isAuto($programme);
        session()->setFlash('success', 'Logbook entry updated' . ($auto ? ' — still approved.' : '. It is awaiting review again.'));
        redirect('/portal/monitoring/log/' . (int) $log->id);
    }

    public function saveLog(Request $request)
    {
        $user = $this->user();
        $placement = WorkflowService::activePlacement($user->id);
        if (!$placement) {
            throw new ValidationException(['content' => ['Record your placement before adding logbook entries.']]);
        }

        $data = $request->getBody();
        $rawContent = (string) ($data['content'] ?? '');
        $content = RichText::clean($rawContent);
        $weekNo  = max(1, (int) ($data['week_no'] ?? 1));

        // A week can be filed with a written entry, a signed scan of the
        // printed logbook page, or both. At least one is required.
        $file = $_FILES['signed_page'] ?? null;
        $hasFile = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && (int) ($file['size'] ?? 0) > 0;

        if ($content === '' && !$hasFile) {
            session()->setFlash('logbook_error', 'Describe the work you did this week or attach the signed logbook page.');
            redirect('/portal/monitoring/new');
        }

        if (RichText::textLength($content) > RichText::MAX_CHARS) {
            session()->setFlash('logbook_error', 'Your entry is too long. Keep it under ' . number_format(RichText::MAX_CHARS) . ' characters.');
            redirect('/portal/monitoring/new');
        }

        $stored = $this->storeLogbookScan($user->id, $file);
        $weekEnding = trim((string) ($data['week_ending'] ?? ''));

        $log = new MonitoringLog();
        $log->placement_id = $placement->id;
        $log->user_id = $user->id;
        $log->period = date('F Y');
        $log->week_no = $weekNo;
        $log->content = $content !== '' ? $content : null;
        $log->week_ending = preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekEnding) ? $weekEnding : null;
        if ($stored) {
            $log->attachment_path = $stored['path'];
            $log->attachment_name = $stored['name'];
            $log->attachment_mime = $stored['mime'];
            $log->attachment_size = $stored['size'];
        }
        $programme = self::currentProgrammeCode($user);
        $log->status = \app\services\LogbookService::statusForSubmission($programme);
        $log->save();

        $auto = \app\services\LogbookService::isAuto($programme);
        session()->setFlash(
            'success',
            ($stored ? 'Logbook entry and signed page saved' : 'Logbook entry saved')
            . ($auto ? ' and approved.' : '. Your supervisor/coordinator will review it.')
        );
        redirect('/portal/monitoring');
    }

    /**
     * Validate and move an uploaded signed logbook scan.
     *
     * @return array{path:string,name:string,mime:string,size:int}|null
     */
    private function storeLogbookScan(int $userId, ?array $file, ?int $ignoreLogId = null): ?array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) <= 0) {
            return null;
        }
        $back = $ignoreLogId !== null ? '/portal/monitoring/log/' . $ignoreLogId . '/edit' : '/portal/monitoring/new';
        if ((int) $file['size'] > 8 * 1024 * 1024) {
            session()->setFlash('logbook_error', 'The signed scan is larger than 8 MB.');
            redirect($back);
        }

        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$ext])) {
            session()->setFlash('logbook_error', 'Attach the signed page as a PDF, JPG, PNG or WEBP file.');
            redirect($back);
        }

        $dir = \core\Application::$ROOT_DIR . '/storage/uploads/logbook';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            session()->setFlash('error', 'Could not create the logbook upload folder.');
            redirect('/portal/monitoring');
        }

        $stored = 'log_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            session()->setFlash('error', 'The signed page could not be saved.');
            redirect('/portal/monitoring');
        }

        return [
            'path' => 'storage/uploads/logbook/' . $stored,
            'name' => (string) $file['name'],
            'mime' => $allowed[$ext],
            'size' => (int) $file['size'],
        ];
    }

    /** Stream a student's own signed logbook page inline. */
    public function viewLogAttachment(Request $request, string $id)
    {
        $user = $this->user();
        $row = db()->fetchOne('SELECT * FROM monitoring_logs WHERE id = ? LIMIT 1', [(int) $id]);
        if (!$row || (int) $row['user_id'] !== (int) $user->id || empty($row['attachment_path'])) {
            session()->setFlash('error', 'Attachment not found.');
            redirect('/portal/monitoring');
        }

        $path = \core\Application::$ROOT_DIR . '/' . ltrim((string) $row['attachment_path'], '/');
        if (!is_file($path)) {
            session()->setFlash('error', 'The uploaded file is missing.');
            redirect('/portal/monitoring');
        }

        $mime = (string) ($row['attachment_mime'] ?: 'application/octet-stream');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . basename((string) ($row['attachment_name'] ?: $path)) . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    /* ---------------------------------------------- step 7 defence */

    public function defence()
    {
        $user = $this->user();
        $record = db()->fetchOne(
            'SELECT * FROM defence_schedules WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$user->id]
        );

        return $this->render('portal/defence', [
            'title' => 'Defence',
            'heading' => 'Defence & assessment',
            'subheading' => 'Your scheduled presentation and score',
            'defence' => $record,
        ]);
    }

    /* ----------------------------------------------- step 8 report */

    public function report()
    {
        $user = $this->user();
        $records = db()->fetchAll(
            'SELECT * FROM reports WHERE user_id = ? ORDER BY id DESC',
            [$user->id]
        );

        return $this->render('portal/report', [
            'title' => 'Reports',
            'heading' => 'My report',
            'subheading' => 'Collation of reports and records',
            'reports' => $records,
        ]);
    }

    public function submitReport(Request $request)
    {
        $user = $this->user();
        $data = $request->getBody();
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new ValidationException(['title' => ['Give your report a title.']]);
        }

        $placement = WorkflowService::activePlacement($user->id);
        $report = new Report();
        $report->user_id = $user->id;
        $report->placement_id = $placement?->id;
        $report->title = $title;
        $report->status = Report::STATUS_SUBMITTED;
        $report->submitted_at = date('Y-m-d H:i:s');
        $report->save();

        session()->setFlash('success', 'Report submitted for review.');
        redirect('/portal/report');
    }

    /* ------------------------------------------ certificates & lists */

    public function certificates()
    {
        $user = $this->user();

        return $this->render('portal/certificates', [
            'title' => 'Certificates',
            'heading' => 'Certificates of completion',
            'subheading' => 'Download your SIWES completion certificate',
            'certificates' => \app\models\CertificateRegistry::forUser($user->id),
            'user' => $user,
        ]);
    }

    public function certificateDownload(Request $request, string $uuid)
    {
        $user = $this->user();
        $cert = \app\models\CertificateRegistry::findByUuid($uuid);
        if (!$cert || (int) $cert->user_id !== (int) $user->id || $cert->isRevoked()) {
            session()->setFlash('error', 'Certificate not found.');
            redirect('/portal/certificates');
        }
        \app\services\CertificateService::download($cert, $user);
    }

    /* -------------------------------------------------- attendance */

    public function attendance()
    {
        $user = $this->user();
        $placement = WorkflowService::activePlacement($user->id);
        $logs = db()->fetchAll(
            'SELECT week_no, period FROM monitoring_logs WHERE user_id = ? ORDER BY week_no ASC',
            [$user->id]
        );

        return $this->render('portal/attendance', [
            'title' => 'Attendance',
            'heading' => 'Attendance',
            'subheading' => 'Week-by-week record of your attachment',
            'placement' => $placement,
            'logs' => $logs,
        ]);
    }

    /* ------------------------------------------------- announcements */

    public function announcements()
    {
        $user = $this->user();

        return $this->render('portal/announcements', [
            'title' => 'Announcements',
            'heading' => 'Announcements',
            'subheading' => 'Notices from the SIWES office',
            'announcements' => \app\models\Announcement::feed('students', 50),
            'user' => $user,
        ]);
    }

    /* ----------------------------------------------------- support */
    public function support()
    {
        $user = $this->user();
        $complaints = db()->fetchAll(
            'SELECT * FROM support_tickets WHERE user_id = ? ORDER BY id DESC',
            [$user->id]
        );

        $ids = array_column($complaints, 'id');
        $latest = \app\models\SupportMessage::latestByTicket($ids);
        $counts = \app\models\SupportMessage::countByTicket($ids);

        // Opening a ticket marks any office reply as read, which clears the
        // "new reply" dot in the sidebar.
        foreach ($complaints as $row) {
            $ticket = \app\models\SupportTicket::find((int) $row['id']);
            if ($ticket && $ticket->student_read_at === null && $ticket->last_author_type === 'admin') {
                $ticket->markReadByStudent();
            }
        }

        return $this->render('portal/support', [
            'title' => 'Support',
            'heading' => 'Support',
            'subheading' => 'Talk to the SIWES office',
            'complaints' => $complaints,
            'latest' => $latest,
            'replyCounts' => $counts,
        ]);
    }

    /** One ticket as a conversation: student and office messages, newest last. */
    public function supportTicket(Request $request, string $uuid)
    {
        $user = $this->user();
        $ticket = $this->ownedTicket($uuid);
        $ticket->markReadByStudent();

        return $this->render('portal/support-thread', [
            'title' => 'Ticket #' . $ticket->id,
            'heading' => $ticket->category ?: 'Issue',
            'subheading' => 'Ticket #' . $ticket->id . ' · ' . ucfirst((string) $ticket->status),
            'ticket' => $ticket,
            'messages' => $ticket->messages(),
        ]);
    }

    public function submitSupport(Request $request)
    {
        $user = $this->user();
        $data = $request->getBody();
        $description = trim((string) ($data['description'] ?? ''));

        if ($description === '') {
            throw new ValidationException(['description' => ['Describe what happened.']]);
        }

        $file = $_FILES['attachment'] ?? null;

        $ticket = new \app\models\SupportTicket();
        $ticket->user_id = $user->id;
        $ticket->category = (string) ($data['category'] ?? 'Other');
        $ticket->description = $description;
        $ticket->priority = !empty($data['urgent']) ? 'urgent' : 'normal';
        $ticket->confidential = !empty($data['confidential']) ? 1 : 0;
        $ticket->status = \app\models\SupportTicket::STATUS_OPEN;
        $ticket->last_author_type = \app\models\SupportMessage::AUTHOR_STUDENT;
        $ticket->save();

        $stored = \app\services\SupportAttachment::present($file) ? \app\services\SupportAttachment::store($user->id, $file) : null;

        $message = new \app\models\SupportMessage();
        $message->ticket_id = $ticket->id;
        $message->author_type = \app\models\SupportMessage::AUTHOR_STUDENT;
        $message->author_id = $user->id;
        $message->author_name = $user->fullName();
        $message->body = $description;
        if ($stored) {
            $message->attachment_path = $stored['path'];
            $message->attachment_name = $stored['name'];
            $message->attachment_mime = $stored['mime'];
            $message->attachment_size = $stored['size'];
        }
        $message->save();

        ActivityLog::log('support.raised', $user->fullName() . ' raised a ' . $ticket->category . ' issue', 'support', $ticket->id);
        session()->setFlash('success', 'Your issue has been raised with the SIWES office.');
        redirect('/portal/support/' . $ticket->uuid);
    }

    /** Student follows up on an existing ticket. */
    public function replySupport(Request $request, string $uuid)
    {
        $user = $this->user();
        $ticket = $this->ownedTicket($uuid);
        $data = $request->getBody();
        $body = trim((string) ($data['message'] ?? ''));

        $file = $_FILES['attachment'] ?? null;
        $stored = \app\services\SupportAttachment::present($file) ? \app\services\SupportAttachment::store($user->id, $file) : null;

        if ($body === '' && !$stored) {
            throw new ValidationException(['message' => ['Write a message or attach a file.']]);
        }
        if (\app\services\SupportAttachment::present($file) && !$stored) {
            throw new ValidationException(['attachment' => [\app\services\SupportAttachment::rejectionReason($file)]]);
        }

        $message = new \app\models\SupportMessage();
        $message->ticket_id = $ticket->id;
        $message->author_type = \app\models\SupportMessage::AUTHOR_STUDENT;
        $message->author_id = $user->id;
        $message->author_name = $user->fullName();
        $message->body = $body !== '' ? $body : null;
        if ($stored) {
            $message->attachment_path = $stored['path'];
            $message->attachment_name = $stored['name'];
            $message->attachment_mime = $stored['mime'];
            $message->attachment_size = $stored['size'];
        }
        $message->save();

        // A student reply re-opens a resolved ticket: the conversation is live
        // again until the office answers or closes it.
        $ticket->touchByStudent(\app\models\SupportTicket::STATUS_OPEN);

        ActivityLog::log('support.replied', $user->fullName() . ' replied on ticket #' . $ticket->id, 'support', $ticket->id);
        session()->setFlash('success', 'Reply sent to the SIWES office.');
        redirect('/portal/support/' . $ticket->uuid);
    }

    /** Stream a student's own ticket attachment. */
    public function supportAttachment(Request $request, string $messageId)
    {
        $user = $this->user();
        $row = db()->fetchOne(
            'SELECT m.*, t.user_id AS ticket_user FROM support_messages m
               JOIN support_tickets t ON t.id = m.ticket_id
              WHERE m.id = ? LIMIT 1',
            [(int) $messageId]
        );
        if (!$row || (int) $row['ticket_user'] !== (int) $user->id || empty($row['attachment_path'])) {
            session()->setFlash('error', 'Attachment not found.');
            redirect('/portal/support');
        }

        $this->streamAttachment(
            (string) $row['attachment_path'],
            (string) ($row['attachment_name'] ?: 'attachment'),
            (string) ($row['attachment_mime'] ?: 'application/octet-stream'),
            !empty($_GET['download'])
        );
    }

    /** Shared inline/download response for an uploaded support file. */
    private function streamAttachment(string $path, string $name, string $mime, bool $download = false): void
    {
        $full = \core\Application::$ROOT_DIR . '/' . ltrim($path, '/');
        if (!is_file($full)) {
            session()->setFlash('error', 'The uploaded file is missing.');
            redirect('/portal/support');
        }

        $inline = !$download && \app\services\SupportAttachment::isPreviewable($mime);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . basename($name) . '"');
        header('Content-Length: ' . (string) filesize($full));
        header('X-Content-Type-Options: nosniff');
        readfile($full);
        exit;
    }

    /** Fetch a ticket that belongs to the signed-in student, or bail out. */
    private function ownedTicket(string $uuid): \app\models\SupportTicket
    {
        $user = $this->user();
        $ticket = \app\models\SupportTicket::findByUuid($uuid);
        if (!$ticket || (int) $ticket->user_id !== (int) $user->id) {
            session()->setFlash('error', 'That ticket could not be found.');
            redirect('/portal/support');
        }
        return $ticket;
    }
}
