<?php

namespace app\models;

/**
 * A receipt issued for a confirmed payment. The PDF is generated on demand so
 * there is no stored file to go stale.
 */
class PaymentReceipt extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $receipt_number = '';
    public ?int $payment_id = null;
    public int $user_id = 0;
    public float $amount = 0.0;
    public string $currency = 'NGN';
    public ?string $items = null;
    public ?int $issued_by = null;
    public ?string $issued_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'payment_receipts';
    }

    public function attributes(): array
    {
        return ['receipt_number', 'payment_id', 'user_id', 'amount', 'currency', 'items', 'issued_by', 'issued_at', 'updated_at'];
    }

    public function rules(): array
    {
        return ['receipt_number' => [self::RULE_REQUIRED], 'user_id' => [self::RULE_REQUIRED]];
    }

    public static function nextNumber(): string
    {
        $prefix = PaymentSetting::get('receipt_prefix', 'ACU/SIWES') . '/' . date('Y') . '/';
        try {
            $row = db()->fetchOne(
                'SELECT receipt_number FROM payment_receipts WHERE receipt_number LIKE ? ORDER BY id DESC LIMIT 1',
                [$prefix . '%']
            );
        } catch (\Throwable $e) {
            $row = null;
        }
        $next = 1;
        if ($row) {
            $parts = explode('/', (string) $row['receipt_number']);
            $next = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    public static function forPayment(int $paymentId): ?PaymentReceipt
    {
        try {
            $row = db()->fetchOne('SELECT * FROM payment_receipts WHERE payment_id = ? ORDER BY id DESC LIMIT 1', [$paymentId]);
        } catch (\Throwable $e) {
            return null;
        }
        return $row ? self::hydrate($row) : null;
    }

    public static function forUser(int $userId): array
    {
        try {
            return db()->fetchAll('SELECT * FROM payment_receipts WHERE user_id = ? ORDER BY id DESC', [$userId]);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function findByNumber(string $number): ?PaymentReceipt
    {
        try {
            $row = db()->fetchOne('SELECT * FROM payment_receipts WHERE receipt_number = ? LIMIT 1', [$number]);
        } catch (\Throwable $e) {
            return null;
        }
        return $row ? self::hydrate($row) : null;
    }

    /**
     * Create a receipt for a confirmed payment (idempotent: a payment has at
     * most one receipt).
     */
    public static function issueFor(Payment $payment, ?int $adminId = null): ?PaymentReceipt
    {
        $existing = self::forPayment((int) $payment->id);
        if ($existing) {
            return $existing;
        }
        if ($payment->status !== Payment::STATUS_CONFIRMED) {
            return null;
        }

        $receipt = new self();
        $receipt->receipt_number = self::nextNumber();
        $receipt->payment_id = (int) $payment->id;
        $receipt->user_id = (int) $payment->user_id;
        $receipt->amount = (float) $payment->amount;
        $receipt->currency = 'NGN';
        $receipt->items = $payment->items;
        $receipt->issued_by = $adminId;
        $receipt->issued_at = date('Y-m-d H:i:s');
        $receipt->save();
        return $receipt;
    }

    private static function hydrate(array $row): self
    {
        $model = new static();
        foreach ($row as $key => $value) {
            if (property_exists($model, $key)) {
                $model->{$key} = $value;
            }
        }
        return $model;
    }

    public function itemList(): array
    {
        if ($this->items === null || $this->items === '') {
            return [];
        }
        $decoded = json_decode($this->items, true);
        return is_array($decoded) ? $decoded : [];
    }
}
