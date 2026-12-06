<?php

namespace app\models;

/**
 * A downloadable document uploaded by the SIWES office.
 *
 * `general = 1` means every student may download it; otherwise it is limited to
 * the programme kinds in document_library_targets (document_library_targets).
 */
class DocumentLibrary extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $title = '';
    public string $category = 'general';
    public ?string $description = null;
    public string $file_path = '';
    public ?string $file_name = null;
    public ?string $mime_type = null;
    public int $file_size = 0;
    public int $general = 1;
    public string $status = 'published';
    public int $sort_order = 0;
    public ?int $uploaded_by = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const CATEGORIES = [
        'general' => 'General',
        'template' => 'Template / Form',
        'guide' => 'Guide / Handbook',
        'letter' => 'Letter',
        'certificate' => 'Certificate',
    ];

    public static function tableName(): string
    {
        return 'document_library';
    }

    public function attributes(): array
    {
        return [
            'title', 'category', 'description', 'file_path', 'file_name', 'mime_type',
            'file_size', 'general', 'status', 'sort_order', 'uploaded_by', 'updated_at',
        ];
    }

    public function rules(): array
    {
        return ['title' => [self::RULE_REQUIRED]];
    }

    public static function root(): string
    {
        return \core\Application::$ROOT_DIR ?? dirname(__DIR__, 2);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    /** Human-readable size. */
    public function sizeLabel(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return $bytes . ' B';
    }

    public function absolutePath(): ?string
    {
        $rel = trim((string) $this->file_path);
        if ($rel === '') {
            return null;
        }
        $abs = self::root() . '/' . ltrim($rel, '/');
        return is_file($abs) ? $abs : null;
    }

    /** Programme kinds this document is assigned to (empty when general). */
    public function targetKinds(): array
    {
        try {
            return array_column(
                db()->fetchAll(
                    'SELECT kind_code FROM document_library_targets WHERE document_id = ?',
                    [(int) $this->id]
                ),
                'kind_code'
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** All documents for the admin screen, newest first. */
    public static function listAll(): array
    {
        try {
            return db()->fetchAll('SELECT * FROM document_library ORDER BY sort_order, id DESC');
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Documents a student may download: everything general/published, plus
     * anything assigned to `$kindCode`. Admin-only drafts are excluded.
     */
    public static function forStudent(string $kindCode = 'SIWES'): array
    {
        try {
            return db()->fetchAll(
                "SELECT d.* FROM document_library d
                 WHERE d.status = 'published'
                   AND (
                        d.general = 1
                        OR EXISTS (
                            SELECT 1 FROM document_library_targets t
                            WHERE t.document_id = d.id AND t.kind_code = ?
                        )
                   )
                 ORDER BY d.sort_order, d.title",
                [$kindCode]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }
}
