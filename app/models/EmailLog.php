<?php

namespace app\models;

class EmailLog extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $recipient = '';
    public string $subject = '';
    public string $body = '';
    public string $status = 'pending';
    public ?string $error_message = null;
    public ?string $created_at = null;

    public function rules(): array
    {
        return [
            'recipient' => [self::RULE_REQUIRED, self::RULE_EMAIL],
            'subject' => [self::RULE_REQUIRED],
            'body' => [self::RULE_REQUIRED],
        ];
    }

    public static function tableName(): string
    {
        return 'email_logs';
    }

    public function attributes(): array
    {
        return ['recipient', 'subject', 'body', 'status', 'error_message'];
    }

    public function save(): bool
    {
        return parent::save();
    }
}
