<?php

namespace app\services;

use app\models\AcceptanceLetter;
use app\models\ActivityLog;
use app\models\User;
use core\ValidationException;

/**
 * Acceptance letters downloaded from the industry must be verified by the
 * SIWES office before they unlock the practical sections.
 */
class AcceptanceService
{
    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    /**
     * Submit an acceptance letter that the student downloaded from the
     * industry. $file must be an entry from $_FILES.
     */
    public static function submit(User $user, string $organisation, array $file, ?string $letterDate = null): AcceptanceLetter
    {
        $organisation = trim($organisation);
        if ($organisation === '') {
            throw new ValidationException(['organisation_name' => ['Choose the industry that accepted you.']]);
        }
        if (!self::validFile($file)) {
            throw new ValidationException(['document' => ['Upload a PDF, JPG or PNG file up to 5 MB.']]);
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

        $date = trim((string) $letterDate);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d');

        // Filed by year and named from the student's own details so the office
        // can identify a letter from the file name alone.
        $dir = AcceptancePolicy::currentDir();
        if ($dir === null) {
            throw new ValidationException(['document' => ['The upload folder could not be created. Contact the office.']]);
        }
        $base = AcceptancePolicy::fileBaseName($user, $organisation, $date);
        $stored = AcceptancePolicy::uniquePath($dir, $base, $ext);
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            throw new ValidationException(['document' => ['The file could not be saved. Try again.']]);
        }
        $relative = AcceptancePolicy::FOLDER . '/' . date('Y') . '/' . $stored;

        $row = new AcceptanceLetter();
        $row->user_id = $user->id;
        $row->organisation_name = $organisation;
        $row->file_path = $relative;
        $row->original_name = $stored;
        $row->mime_type = $allowed[$ext];
        $row->file_size = (int) $file['size'];
        $row->letter_date = $date;
        $programme = ProgrammeSettings::forUser($user);
        $auto = AcceptancePolicy::isAuto($programme);
        $row->status = $auto ? self::STATUS_APPROVED : self::STATUS_UPLOADED;
        if ($auto) {
            $row->review_note = 'Auto-approved on upload';
        }
        $row->save();

        ActivityLog::log(
            $auto ? 'acceptance.auto_approved' : 'acceptance.uploaded',
            $user->fullName() . ' uploaded an acceptance letter for ' . $organisation,
            'acceptance',
            $row->id
        );
        return $row;
    }

    public static function review(int $id, bool $approve, ?string $note, int $adminId): bool
    {
        $row = AcceptanceLetter::find($id);
        if (!$row) {
            return false;
        }
        $row->status = $approve ? self::STATUS_APPROVED : self::STATUS_REJECTED;
        $row->reviewed_by = $adminId;
        $row->review_note = $note;
        $row->save();

        ActivityLog::log(
            $approve ? 'acceptance.approved' : 'acceptance.rejected',
            'Acceptance #' . $row->id . ' ' . $row->status,
            'acceptance',
            (int) $row->id
        );
        return true;
    }

    /** True once at least one acceptance letter is approved. */
    public static function hasApproved(int $userId): bool
    {
        try {
            return (bool) db()->fetchOne(
                'SELECT id FROM acceptance_letters WHERE user_id = ? AND status = ? LIMIT 1',
                [$userId, self::STATUS_APPROVED]
            );
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Approved acceptance letters — the files the industry gave the student. */
    public static function downloadableFor(int $userId): array
    {
        try {
            return db()->fetchAll(
                'SELECT * FROM acceptance_letters WHERE user_id = ? AND status = ? ORDER BY id DESC',
                [$userId, self::STATUS_APPROVED]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /* --------------------------------------------------- admin operations */

    /**
     * Archive a wrongly uploaded file and replace it with a corrected one.
     * The old file is moved to storage/uploads/acceptance/old, never deleted.
     */
    public static function replaceFile(int $id, array $file, int $adminId): bool
    {
        $row = AcceptanceLetter::find($id);
        if (!$row) {
            return false;
        }
        if (!self::validFile($file)) {
            throw new ValidationException(['document' => ['Upload a PDF, JPG or PNG file up to 5 MB.']]);
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $dir = AcceptancePolicy::currentDir();
        if ($dir === null) {
            throw new ValidationException(['document' => ['The upload folder could not be created.']]);
        }

        // Name the replacement after the same student, using the row's owner.
        $student = User::find((int) $row->user_id);
        $base = AcceptancePolicy::fileBaseName($student ?: [], (string) $row->organisation_name, (string) $row->letter_date);
        $stored = AcceptancePolicy::uniquePath($dir, $base, $ext);
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            throw new ValidationException(['document' => ['The file could not be saved. Try again.']]);
        }

        AcceptancePolicy::archive($row->file_path);

        $row->file_path = AcceptancePolicy::FOLDER . '/' . date('Y') . '/' . $stored;
        $row->original_name = $stored;
        $row->mime_type = $allowed[$ext];
        $row->file_size = (int) $file['size'];
        $row->status = AcceptancePolicy::statusForSubmission();
        $row->reviewed_by = $adminId;
        $row->review_note = 'File replaced by the SIWES office';
        $row->save();

        ActivityLog::log('acceptance.file_replaced', 'Acceptance #' . $row->id . ' file replaced', 'acceptance', (int) $row->id);
        return true;
    }

    /** Archive the stored file of a letter without touching the record. */
    public static function archiveFile(int $id): bool
    {
        $row = AcceptanceLetter::find($id);
        if (!$row || !$row->file_path) {
            return false;
        }
        return AcceptancePolicy::archive($row->file_path) !== null;
    }

    /**
     * Rename stored files that still use the old acc_<id>_<random> scheme.
     *
     * @return array{moved:int, skipped:int, errors:int}
     */
    public static function backfillFileNames(): array
    {
        $moved = 0;
        $skipped = 0;
        $errors = 0;

        $rows = db()->fetchAll(
            "SELECT a.*, u.first_name, u.middle_name, u.last_name, u.username, u.matric_number
             FROM acceptance_letters a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id"
        );

        foreach ($rows as $row) {
            $relative = (string) ($row['file_path'] ?? '');
            if ($relative === '') {
                $skipped++;
                continue;
            }
            $abs = Letterhead::root() . '/' . ltrim($relative, '/');
            if (!is_file($abs)) {
                $skipped++;
                continue;
            }

            $basename = basename($abs);
            if (!AcceptancePolicy::isLegacyName($basename)) {
                $skipped++;
                continue;
            }

            $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
            $dir = AcceptancePolicy::currentDir();
            if ($dir === null) {
                $errors++;
                continue;
            }

            $base = AcceptancePolicy::fileBaseName($row, (string) ($row['organisation_name'] ?? ''), (string) ($row['letter_date'] ?? ''));
            $target = AcceptancePolicy::uniquePath($dir, $base, $ext);
            if (!@rename($abs, $dir . '/' . $target)) {
                $errors++;
                continue;
            }

            db()->query(
                'UPDATE acceptance_letters SET file_path = ?, original_name = ?, updated_at = ? WHERE id = ?',
                [AcceptancePolicy::FOLDER . '/' . date('Y') . '/' . $target, $target, date('Y-m-d H:i:s'), (int) $row['id']]
            );
            $moved++;
        }

        if ($moved > 0) {
            try {
                ActivityLog::log('acceptance.files_renamed', $moved . ' acceptance file(s) renamed from student details', 'acceptance', 0);
            } catch (\Throwable $e) {
                // Best effort.
            }
        }

        return ['moved' => $moved, 'skipped' => $skipped, 'errors' => $errors];
    }

    /** True when a download by the office should force a save-as. */
    public static function adminFileName($row): string
    {
        $grab = static function (string $key) use ($row): string {
            if (is_array($row)) {
                return (string) ($row[$key] ?? '');
            }
            return (string) ($row->{$key} ?? '');
        };

        $name = trim($grab('original_name'));
        if ($name !== '' && !AcceptancePolicy::isLegacyName($name)) {
            return $name;
        }
        $ext = strtolower(pathinfo($grab('file_path'), PATHINFO_EXTENSION)) ?: 'pdf';
        $base = AcceptancePolicy::fileBaseName(
            $row,
            $grab('organisation_name'),
            $grab('letter_date')
        );
        return $base . '.' . $ext;
    }

    public static function validFile(?array $file): bool
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return false;
        }
        if (((int) ($file['size'] ?? 0)) <= 0 || ((int) $file['size']) > 5 * 1024 * 1024) {
            return false;
        }
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        return in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true);
    }
}
