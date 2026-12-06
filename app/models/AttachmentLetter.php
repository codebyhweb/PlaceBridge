<?php

namespace app\models;

class AttachmentLetter extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $user_id = 0;
    public string $reference = '';
    public string $organisation_name = '';
    public ?string $organisation_address = null;
    public ?string $organisation_city = null;
    public ?string $attention = null;
    public int $duration_months = 3;
    public ?string $letter_date = null;
    public ?string $body_override = null;
    public string $status = 'issued';
    public ?string $generated_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'attachment_letters';
    }

    public function attributes(): array
    {
        return [
            'user_id', 'reference', 'organisation_name', 'organisation_address',
            'organisation_city', 'attention',
            'duration_months', 'letter_date', 'body_override', 'status',
            'generated_at', 'updated_at',
        ];
    }

    public function rules(): array
    {
        return [
            'organisation_name' => [self::RULE_REQUIRED],
        ];
    }

    public static function forUser(int $userId): array
    {
        return db()->fetchAll(
            'SELECT * FROM attachment_letters WHERE user_id = ? ORDER BY id DESC',
            [$userId]
        );
    }

    public static function countForUser(int $userId): int
    {
        return (int) (db()->fetchOne(
            'SELECT COUNT(*) AS c FROM attachment_letters WHERE user_id = ?',
            [$userId]
        )['c'] ?? 0);
    }

    /**
     * True once the system has rendered (generated) at least one letter for the
     * student. Generating the letter IS the introduction/application letter —
     * there is nothing for the student to upload or tick.
     */
    public static function hasGenerated(int $userId): bool
    {
        try {
            $row = db()->fetchOne(
                'SELECT generated_at FROM attachment_letters WHERE user_id = ? ORDER BY id DESC LIMIT 1',
                [$userId]
            );
            return (bool) $row && !empty($row['generated_at']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** How many of the student's letters have actually been generated. */
    public static function generatedCount(int $userId): int
    {
        try {
            $rows = db()->fetchAll(
                'SELECT generated_at FROM attachment_letters WHERE user_id = ?',
                [$userId]
            );
            $n = 0;
            foreach ($rows as $r) {
                if (!empty($r['generated_at'])) {
                    $n++;
                }
            }
            return $n;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Stamp the letter as generated. Called whenever the letter is rendered for
     * viewing or printing, so the record reflects reality without the student
     * having to tick anything.
     */
    public function markGenerated(): void
    {
        if ($this->generated_at) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->generated_at = $now;
        try {
            db()->query('UPDATE attachment_letters SET generated_at = ? WHERE id = ?', [$now, (int) $this->id]);
        } catch (\Throwable $e) {
            // Column not migrated yet — the letter still renders.
        }
    }

    /** Human label for the letter's workflow state. */
    public function isApplicationLetter(): bool
    {
        return !empty($this->generated_at);
    }

    /** Reference in the university format, e.g. SIWES 2026/24N03096. */
    public static function nextReference(string $matric): string
    {
        $year = date('Y');
        $stub = preg_replace('/[^0-9A-Za-z]/', '', $matric);
        $stub = strtoupper((string) substr($stub, -8)) ?: '0000';
        $base = 'SIWES ' . $year . '/' . $stub;

        $candidate = $base;
        $suffix = 1;
        while (db()->fetchOne('SELECT id FROM attachment_letters WHERE reference = ? LIMIT 1', [$candidate])) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }
        return $candidate;
    }

    public function organisation(): string
    {
        $city = trim((string) ($this->organisation_city ?? ''));
        return $city !== '' ? $this->organisation_name . ', ' . $city : $this->organisation_name;
    }

    public static function monthsBetween(?string $start, ?string $end): int
    {
        if (!$start || !$end) {
            return 3;
        }
        $a = strtotime($start);
        $b = strtotime($end);
        if (!$a || !$b || $b <= $a) {
            return 3;
        }
        return max(1, (int) round(($b - $a) / (60 * 60 * 24 * 30.44)));
    }
}
