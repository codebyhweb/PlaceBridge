<?php

namespace app\services;

use app\models\ActivityLog;
use app\models\DocumentLibrary;

/**
 * Upload / assign / delete documents in the general document library.
 *
 * "General" documents are visible to every student; the others are limited to
 * the selected programme kinds. At least one of the two must be chosen.
 */
class DocumentLibraryService
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    private const ALLOWED_EXT = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'zip'  => 'application/zip',
    ];

    public static function root(): string
    {
        return \core\Application::$ROOT_DIR ?? dirname(__DIR__, 2);
    }

    /**
     * Create a document from the admin form.
     *
     * @return array{ok: bool, error?: string, id?: int}
     */
    public static function create(array $data, ?array $file, ?int $adminId = null): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Enter a title for the document.'];
        }

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Choose the file to upload.'];
        }
        if (((int) ($file['size'] ?? 0)) <= 0) {
            return ['ok' => false, 'error' => 'That file is empty.'];
        }
        if (((int) $file['size']) > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'The file must be 20 MB or smaller.'];
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED_EXT[$ext])) {
            return ['ok' => false, 'error' => 'Allowed files: PDF, Word, Excel, PowerPoint, JPG, PNG or ZIP.'];
        }

        $general = !empty($data['general']) ? 1 : 0;
        $targets = array_values(array_filter(array_map('strval', (array) ($data['kinds'] ?? []))));
        if (!$general && $targets === []) {
            return ['ok' => false, 'error' => 'Choose "General" or assign the document to at least one programme.'];
        }

        $dir = self::root() . '/storage/uploads/library';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => 'The upload folder could not be created.'];
        }

        $stored = 'doc_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            return ['ok' => false, 'error' => 'The file could not be saved.'];
        }

        $category = (string) ($data['category'] ?? 'general');
        if (!isset(DocumentLibrary::CATEGORIES[$category])) {
            $category = 'general';
        }
        $status = ($data['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

        $doc = new DocumentLibrary();
        $doc->title = $title;
        $doc->category = $category;
        $doc->description = trim((string) ($data['description'] ?? '')) ?: null;
        $doc->file_path = 'storage/uploads/library/' . $stored;
        $doc->file_name = (string) ($file['name'] ?? 'document.' . $ext);
        $doc->mime_type = self::ALLOWED_EXT[$ext];
        $doc->file_size = (int) $file['size'];
        $doc->general = $general;
        $doc->status = $status;
        $doc->sort_order = (int) ($data['sort_order'] ?? 0);
        $doc->uploaded_by = $adminId;
        $doc->save();

        self::syncTargets((int) $doc->id, $general ? [] : $targets);

        ActivityLog::log('document.uploaded', 'Document "' . $title . '" uploaded to the library', 'document', (int) $doc->id);

        return ['ok' => true, 'id' => (int) $doc->id];
    }

    /** Replace the programme-kind assignments of a document. */
    public static function syncTargets(int $documentId, array $kinds): void
    {
        try {
            db()->query('DELETE FROM document_library_targets WHERE document_id = ?', [$documentId]);
            foreach (array_unique($kinds) as $kind) {
                $kind = preg_replace('/[^A-Z0-9_]/', '', strtoupper((string) $kind));
                if ($kind === '') {
                    continue;
                }
                db()->query(
                    'INSERT INTO document_library_targets (uuid, document_id, kind_code) VALUES (?, ?, ?)',
                    [bin2hex(random_bytes(16)), $documentId, $kind]
                );
            }
        } catch (\Throwable $e) {
            // Assignments are best effort; the document stays usable as general or not.
        }
    }

    /** Change a document's visibility/assignments (from the list screen). */
    public static function update(DocumentLibrary $doc, array $data): array
    {
        $general = !empty($data['general']) ? 1 : 0;
        $targets = array_values(array_filter(array_map('strval', (array) ($data['kinds'] ?? []))));
        if (!$general && $targets === []) {
            return ['ok' => false, 'error' => 'Choose "General" or assign at least one programme.'];
        }

        $title = trim((string) ($data['title'] ?? $doc->title));
        if ($title !== '') {
            $doc->title = $title;
        }
        $doc->general = $general;
        $doc->status = ($data['status'] ?? $doc->status) === 'draft' ? 'draft' : 'published';
        $doc->save();
        self::syncTargets((int) $doc->id, $general ? [] : $targets);

        return ['ok' => true];
    }

    /** Delete a document and its file. */
    public static function delete(DocumentLibrary $doc): void
    {
        $abs = $doc->absolutePath();
        if ($abs !== null && str_contains(str_replace('\\', '/', $abs), '/storage/uploads/library/')) {
            @unlink($abs);
        }
        try {
            db()->query('DELETE FROM document_library_targets WHERE document_id = ?', [(int) $doc->id]);
        } catch (\Throwable $e) {
            // Ignore.
        }
        db()->query('DELETE FROM document_library WHERE id = ?', [(int) $doc->id]);
        ActivityLog::log('document.deleted', 'Document "' . $doc->title . '" deleted', 'document', (int) $doc->id);
    }

    /** Send a document to the browser (inline for PDFs, download otherwise). */
    public static function stream(DocumentLibrary $doc, bool $forceDownload = false): bool
    {
        $abs = $doc->absolutePath();
        if ($abs === null) {
            return false;
        }
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $name = $doc->file_name ?: basename($abs);
        $disposition = ($forceDownload || $ext !== 'pdf') ? 'attachment' : 'inline';

        header('Content-Type: ' . ($doc->mime_type ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($abs));
        header('Content-Disposition: ' . $disposition . '; filename="' . preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $name) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($abs);
        exit;
    }
}
