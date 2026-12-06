<?php

namespace app\services;

use app\models\ActivityLog;
use app\models\Clearance;
use app\models\DefenceSchedule;
use app\models\Payment;
use app\models\Placement;
use app\models\User;
use core\ValidationException;

/**
 * Step 1-4 of the SIWES workflow: orientation, student submission,
 * payment + bursary confirmation, and document issuance.
 */
class WorkflowService
{
    public const FINANCIAL_YEAR_START_MONTH = 9;

    public static function session(): string
    {
        // The admin-managed academic_sessions table is the source of truth.
        try {
            return \app\models\AcademicSession::currentName();
        } catch (\Throwable $e) {
            // Fall through to the derived academic year.
        }

        $month = (int) date('n');
        $year = (int) date('Y');
        $start = $month >= self::FINANCIAL_YEAR_START_MONTH ? $year : $year - 1;
        return $start . '/' . ($start + 1);
    }

    /* --------------------------------------------- step 2: submission */

    public static function submitClearance(User $user, array $data): Clearance
    {
        $departmentId = (int) ($data['department_id'] ?? 0);
        if ($departmentId <= 0) {
            throw new ValidationException(['department_id' => ['Select your department.']]);
        }
        if (trim((string) ($data['username'] ?? '')) === '') {
            throw new ValidationException(['username' => ['Your matriculation number is required.']]);
        }

        $existing = db()->fetchOne(
            'SELECT id FROM clearances WHERE user_id = ? AND session = ? LIMIT 1',
            [$user->id, self::session()]
        );
        if ($existing) {
            throw new ValidationException(['department_id' => ['You already submitted your details for this session.']]);
        }

        $user->username = trim((string) $data['username']);
        $user->first_name = trim((string) ($data['first_name'] ?? $user->first_name ?? ''));
        $user->last_name = trim((string) ($data['last_name'] ?? $user->last_name ?? ''));
        $user->phone = trim((string) ($data['phone'] ?? $user->phone ?? ''));
        $user->department_id = $departmentId;
        $user->program_id = isset($data['program_id']) && (int) $data['program_id'] > 0 ? (int) $data['program_id'] : null;
        $user->save();

        $clearance = new Clearance();
        $clearance->user_id = $user->id;
        $clearance->department_id = $departmentId;
        $clearance->program_id = $user->program_id;
        $clearance->session = self::session();
        $clearance->status = Clearance::STATUS_SUBMITTED;
        $clearance->submitted_at = date('Y-m-d H:i:s');
        $clearance->save();

        ActivityLog::log('clearance.submitted', $user->fullName() . ' submitted clearance details', 'clearance', $clearance->id);
        return $clearance;
    }

    public static function decideClearance(Clearance $clearance, bool $approve, ?string $remarks, int $adminId): Clearance
    {
        $clearance->status = $approve ? Clearance::STATUS_APPROVED : Clearance::STATUS_REJECTED;
        $clearance->approved_by = $adminId;
        $clearance->approved_at = date('Y-m-d H:i:s');
        $clearance->remarks = $remarks;
        $clearance->save();

        ActivityLog::log(
            $approve ? 'clearance.approved' : 'clearance.rejected',
            'Clearance #' . $clearance->id . ' ' . $clearance->status,
            'clearance',
            $clearance->id
        );
        return $clearance;
    }

    /* ------------------------------------------------ step 3: payment */

    public static function draftPayment(): Payment
    {
        $payment = new Payment();
        $payment->payment_number = self::nextPaymentNumber();
        $payment->amount = 0.0;
        $payment->items = json_encode([
            ['name' => 'SIWES Logbook', 'amount' => 0],
        ]);
        $payment->channel = 'bank_transfer';
        $payment->status = Payment::STATUS_PENDING;
        return $payment;
    }

    public static function nextPaymentNumber(): string
    {
        $prefix = 'SIWES-' . date('Y') . '-';
        $row = db()->fetchOne(
            "SELECT payment_number FROM payments WHERE payment_number LIKE ? ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );
        $next = 1;
        if ($row) {
            $parts = explode('-', (string) $row['payment_number']);
            $next = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public static function submitPaymentProof(User $user, array $data): Payment
    {
        $reference = trim((string) ($data['reference'] ?? ''));
        $amount = (float) ($data['amount'] ?? 0);

        if ($reference === '') {
            throw new ValidationException(['reference' => ['Provide the bank teller or transfer reference.']]);
        }
        if ($amount <= 0) {
            throw new ValidationException(['amount' => ['Enter the amount you paid.']]);
        }

        $clearance = db()->fetchOne(
            'SELECT id FROM clearances WHERE user_id = ? AND session = ? ORDER BY id DESC LIMIT 1',
            [$user->id, self::session()]
        );

        $payment = new Payment();
        $payment->payment_number = self::nextPaymentNumber();
        $payment->user_id = $user->id;
        $payment->clearance_id = $clearance ? (int) $clearance['id'] : null;
        $payment->amount = $amount;
        $payment->reference = $reference;
        $payment->receipt_no = trim((string) ($data['receipt_no'] ?? '')) ?: null;
        $payment->channel = (string) ($data['channel'] ?? 'bank_transfer');
        $payment->items = json_encode([['name' => (string) ($data['items'] ?? 'SIWES Logbook'), 'amount' => $amount]]);
        $payment->status = Payment::STATUS_AWAITING;
        $payment->save();

        ActivityLog::log('payment.submitted', 'Payment ' . $payment->payment_number . ' submitted for confirmation', 'payment', $payment->id);
        return $payment;
    }

    public static function confirmPayment(Payment $payment, int $adminId, bool $confirmed, ?string $note): Payment
    {
        $payment->status = $confirmed ? Payment::STATUS_CONFIRMED : Payment::STATUS_REJECTED;
        $payment->confirmed_by = $adminId;
        $payment->confirmed_at = date('Y-m-d H:i:s');
        $payment->note = $note;
        $payment->save();

        ActivityLog::log(
            $confirmed ? 'payment.confirmed' : 'payment.rejected',
            'Payment ' . $payment->payment_number . ' ' . $payment->status,
            'payment',
            $payment->id
        );
        return $payment;
    }

    public static function hasConfirmedPayment(int $userId): bool
    {
        $row = db()->fetchOne(
            'SELECT id FROM payments WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1',
            [$userId, Payment::STATUS_CONFIRMED]
        );
        return (bool) $row;
    }

    /**
     * Record a payment that the office/bursary has already confirmed — used when an
     * administrator creates a student (single or CSV) and marks them as paid.
     *
     * @param float|null $amount Null/0 keeps the session's published price.
     */
    public static function recordConfirmedPayment(User $user, int $adminId, ?float $amount = null, ?string $reference = null): ?Payment
    {
        // Never create a second confirmed payment for the same student.
        if (self::hasConfirmedPayment($user->id)) {
            return null;
        }

        $amount = $amount !== null && $amount > 0 ? $amount : self::paymentAmount();
        $reference = $reference !== null && trim($reference) !== ''
            ? trim($reference)
            : 'ADMIN-' . strtoupper(bin2hex(random_bytes(4)));

        $clearance = db()->fetchOne(
            'SELECT id FROM clearances WHERE user_id = ? AND session = ? ORDER BY id DESC LIMIT 1',
            [$user->id, self::session()]
        );

        $payment = new Payment();
        $payment->payment_number = self::nextPaymentNumber();
        $payment->user_id = $user->id;
        $payment->clearance_id = $clearance ? (int) $clearance['id'] : null;
        $payment->amount = $amount;
        $payment->reference = $reference;
        $payment->channel = 'bank_transfer';
        $payment->items = json_encode([['name' => 'SIWES Logbook', 'amount' => $amount]]);
        $payment->status = Payment::STATUS_CONFIRMED;
        $payment->confirmed_by = $adminId > 0 ? $adminId : null;
        $payment->confirmed_at = date('Y-m-d H:i:s');
        $payment->note = 'Recorded as paid by the SIWES office.';
        $payment->save();

        ActivityLog::log(
            'payment.recorded',
            'Payment ' . $payment->payment_number . ' recorded as confirmed for ' . $user->fullName(),
            'payment',
            $payment->id
        );

        return $payment;
    }

    /** The published SIWES logbook fee for this session, falling back to 0. */
    public static function paymentAmount(): float
    {
        try {
            // Payment settings win; the older system setting is the fallback.
            $configured = \app\models\PaymentSetting::float('logbook_fee', 0.0);
            if ($configured > 0) {
                return $configured;
            }
            return (float) \app\models\SystemSetting::get('logbook_fee', '0');
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    /* -------------------------------------- step 4: document issuance */

    public static function nextDocumentReference(string $docType): string
    {
        $prefix = 'ACU/' . strtoupper(substr($docType, 0, 3)) . '/' . date('Y') . '/';
        $row = db()->fetchOne(
            'SELECT reference_no FROM documents WHERE reference_no LIKE ? ORDER BY id DESC LIMIT 1',
            [$prefix . '%']
        );
        $next = 1;
        if ($row) {
            $parts = explode('/', (string) $row['reference_no']);
            $next = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /* ------------------------------------------------ placement helpers */

    public static function activePlacement(int $userId): ?Placement
    {
        $row = db()->fetchOne(
            'SELECT id FROM placements WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$userId]
        );
        return $row ? Placement::find((int) $row['id']) : null;
    }

    /**
     * The full progress map driving every dashboard tile.
     */
    /** True when the student has uploaded the organisation's acceptance letter. */
    public static function hasAcceptanceLetter(int $userId): bool
    {
        try {
            return (bool) db()->fetchOne(
                'SELECT id FROM acceptance_letters WHERE user_id = ? LIMIT 1',
                [$userId]
            );
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function progressFor(User $user): array
    {
        $session = self::session();
        $clearance = db()->fetchOne(
            'SELECT * FROM clearances WHERE user_id = ? AND session = ? ORDER BY id DESC LIMIT 1',
            [$user->id, $session]
        );
        $payment = db()->fetchOne(
            'SELECT * FROM payments WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$user->id]
        );
        $documents = (int) (db()->fetchOne(
            'SELECT COUNT(*) AS c FROM documents WHERE user_id = ?',
            [$user->id]
        )['c'] ?? 0);
        $placement = self::activePlacement($user->id);
        $visits = $placement ? (int) (db()->fetchOne(
            'SELECT COUNT(*) AS c FROM visits WHERE placement_id = ?',
            [$placement->id]
        )['c'] ?? 0) : 0;
        $defence = db()->fetchOne(
            'SELECT * FROM defence_schedules WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$user->id]
        );
        $report = db()->fetchOne(
            'SELECT * FROM reports WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$user->id]
        );

        $paymentConfirmed = $payment && $payment['status'] === Payment::STATUS_CONFIRMED;
        $hasAcceptance = self::hasAcceptanceLetter($user->id);

        return [
            'session' => $session,
            'orientation' => ['done' => true, 'label' => 'SIWES orientation'],
            'request' => ['done' => \app\models\AttachmentLetter::hasGenerated($user->id), 'label' => 'Application letter generated'],
            'submission' => ['done' => (bool) $clearance, 'label' => 'Details submitted'],
            'clearance' => ['done' => $clearance && $clearance['status'] === Clearance::STATUS_APPROVED, 'label' => 'Clearance approved'],
            // Payment is the key to everything practical — it gates the rest.
            'payment' => ['done' => $paymentConfirmed, 'label' => 'Payment confirmed'],
            'acceptance' => ['done' => $hasAcceptance, 'label' => 'Acceptance letter uploaded'],
            'documents' => ['done' => $documents > 0, 'count' => $documents, 'label' => 'Documents issued'],
            'placement' => ['done' => (bool) $placement, 'label' => 'Placement recorded'],
            'visits' => ['done' => $visits > 0, 'count' => $visits, 'label' => 'Industrial visit'],
            'defence' => ['done' => $defence && $defence['status'] === DefenceSchedule::STATUS_ASSESSED, 'label' => 'Defence & assessment'],
            'report' => ['done' => $report && in_array($report['status'], ['reviewed', 'accepted'], true), 'label' => 'Report collated'],
        ];
    }
}
