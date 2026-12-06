<?php

namespace app\services;

use core\Application;

/**
 * Shared validation + storage for support-ticket attachments.
 *
 * Students and staff both attach evidence (screenshots of a payslip, a scanned
 * letter, a photo of a signed logbook page), so the rules and the folder layout
 * live in one place.
 */
class SupportAttachment
{
    /** 10 MB per file. */
    public const MAX_BYTES = 10 * 1024 * 1024;

    /** extension => mime */
    public const ALLOWED = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /**
     * Normalise $_FILES['x'] — PHP gives the same shape for one file or many.
     */
    public static function normalize(array $files): array
    {
        if (!isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return [$files];
        }
        $out = [];
        foreach ($files['name'] as $i => $name) {
            $out[] = [
                'name'     => $name,
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$i] ?? 0,
            ];
        }
        return $out;
    }

    /** True when the slot actually carries a file. */
    public static function present(?array $file): bool
    {
        return $file
            && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && (int) ($file['size'] ?? 0) > 0;
    }

    /**
     * Move one uploaded file into storage/uploads/support.
     *
     * @return array{path:string,name:string,mime:string,size:int}|null  null when invalid.
     */
    public static function store(int $userId, ?array $file): ?array
    {
        if (!self::present($file)) {
            return null;
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            return null;
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$ext])) {
            return null;
        }

        $dir = Application::$ROOT_DIR . '/storage/uploads/support';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }

        $stored = 'sp_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $stored)) {
            return null;
        }

        return [
            'path' => 'storage/uploads/support/' . $stored,
            'name' => self::cleanName((string) $file['name']),
            'mime' => self::ALLOWED[$ext],
            'size' => (int) $file['size'],
        ];
    }

    /** Human message explaining why store() returned null. */
    public static function rejectionReason(?array $file): string
    {
        if (!self::present($file)) {
            return 'Attach a PDF, image or Word document.';
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return 'That file is larger than 10 MB.';
        }
        return 'Attach a PDF, JPG, PNG, WEBP or Word document.';
    }

    /** Keep the original name legible but safe for a Content-Disposition header. */
    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\w.\- ()\[\]]+/u', '_', $name) ?? 'attachment';
        return mb_strimwidth($name, 0, 120, '…');
    }

    /** Readable size, e.g. "412 KB". */
    public static function humanSize(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024) . ' KB';
        }
        return round($bytes / (1024 * 1024), 1) . ' MB';
    }

    /** Inline for images/PDFs, download for Word documents. */
    public static function isPreviewable(?string $mime): bool
    {
        return in_array((string) $mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true);
    }
}
