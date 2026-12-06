<?php

namespace app\services;

use app\models\ActivityLog;
use app\models\AttachmentLetter;
use app\models\Letter;
use app\models\User;
use core\ValidationException;

/**
 * Multi-industry letters: a student may address the same request to several
 * organisations at once, each becomes its own printable letter.
 */
class LetterService
{
    public const MAX_PER_BATCH = 20;

    /**
     * Create one letter per industry in $industries (each an array with
     * name/city/address/attention).
     *
     * @return array<int, AttachmentLetter>
     */
    public static function createMany(User $user, array $industries): array
    {
        $clean = [];
        foreach ($industries as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $clean[] = [
                'name' => $name,
                'city' => trim((string) ($row['city'] ?? '')),
                'address' => trim((string) ($row['address'] ?? '')),
                'attention' => trim((string) ($row['attention'] ?? '')),
            ];
        }

        if ($clean === []) {
            throw new ValidationException(['industries' => ['Add at least one industry.']]);
        }
        if (count($clean) > self::MAX_PER_BATCH) {
            throw new ValidationException(['industries' => ['You can address at most ' . self::MAX_PER_BATCH . ' industries at a time.']]);
        }

        $created = [];
        foreach ($clean as $row) {
            $letter = new AttachmentLetter();
            $letter->user_id = $user->id;
            $letter->reference = AttachmentLetter::nextReference($user->matricNumber());
            $letter->organisation_name = $row['name'];
            $letter->organisation_city = $row['city'] !== '' ? $row['city'] : null;
            $letter->organisation_address = $row['address'] !== '' ? $row['address'] : null;
            $letter->attention = $row['attention'] !== '' ? $row['attention'] : null;
            $letter->duration_months = (int) (\app\models\SiwesSetting::get('min_duration_months', 3));
            $letter->letter_date = date('Y-m-d');
            $letter->status = 'issued';
            $letter->save();
            $created[] = $letter;
        }

        ActivityLog::log(
            'letters.batch',
            $user->fullName() . ' created ' . count($created) . ' attachment letter(s)',
            'letter',
            (int) ($created[0]->id ?? 0)
        );

        return $created;
    }

    /**
     * Parse the "industries" form input (newline separated "Name | City | Address")
     * plus the partner multiselect.
     */
    public static function parseBatchInput(array $body): array
    {
        $rows = [];

        // 1. Curated partners chosen with checkboxes.
        foreach ((array) ($body['partner_ids'] ?? []) as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            $partner = \app\models\IndustryPartner::find($id);
            if (!$partner) {
                continue;
            }
            $rows[] = [
                'name' => $partner->name,
                'city' => (string) ($partner->city ?? ''),
                'address' => (string) ($partner->address ?? ''),
                'attention' => (string) ($partner->contact_person ?? ''),
            ];
        }

        // 2. Free-typed lines: "Name | City | Address".
        $raw = trim((string) ($body['industries'] ?? ''));
        if ($raw !== '') {
            foreach (preg_split('/\R/', $raw) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = array_map('trim', explode('|', $line));
                $rows[] = [
                    'name' => $parts[0] ?? '',
                    'city' => $parts[1] ?? '',
                    'address' => $parts[2] ?? '',
                    'attention' => $parts[3] ?? '',
                ];
            }
        }

        return $rows;
    }

    /** Letters the student has raised, for the "my letters" view. */
    public static function forStudent(int $userId): array
    {
        return \app\models\AttachmentLetter::forUser($userId);
    }
}
