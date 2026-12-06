<?php

namespace app\models;

class Payment extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $payment_number = '';
    public int $user_id = 0;
    public ?int $clearance_id = null;
    public float $amount = 0.0;
    public ?string $items = null;
    public string $channel = 'bank_transfer';
    public ?string $reference = null;
    public ?string $receipt_no = null;
    public string $status = 'pending';
    public ?int $confirmed_by = null;
    public ?string $confirmed_at = null;
    public ?string $note = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const STATUS_PENDING = 'pending';
    public const STATUS_AWAITING = 'awaiting_bursary';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';

    public static function tableName(): string
    {
        return 'payments';
    }

    public function attributes(): array
    {
        return [
            'payment_number', 'user_id', 'clearance_id', 'amount', 'items', 'channel',
            'reference', 'receipt_no', 'status', 'confirmed_by', 'confirmed_at', 'note', 'updated_at',
        ];
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    public function confirmer(): ?Admin
    {
        return $this->confirmed_by ? Admin::find($this->confirmed_by) : null;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pending payment',
            self::STATUS_AWAITING => 'Awaiting bursary confirmation',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_REJECTED => 'Rejected',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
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
