<?php

namespace app\models;

class Admin extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'siwes_officer';
    public ?string $phone = null;
    public int $status = 1;
    public ?string $last_login_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public const ROLE_SUPER = 'super_admin';
    public const ROLE_OFFICER = 'siwes_officer';
    public const ROLE_BURSARY = 'bursary';
    public const ROLE_COORDINATOR = 'coordinator';

    public static function tableName(): string
    {
        return 'admins';
    }

    public function attributes(): array
    {
        return ['name', 'email', 'password', 'role', 'phone', 'status', 'last_login_at', 'updated_at'];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED],
            'email' => [self::RULE_REQUIRED, self::RULE_EMAIL, [self::RULE_UNIQUE, 'class' => self::class]],
            'password' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 8]],
        ];
    }

    public function roles(): array
    {
        return [
            self::ROLE_SUPER => 'Super Administrator',
            self::ROLE_OFFICER => 'SIWES Officer',
            self::ROLE_BURSARY => 'Bursary Officer',
            self::ROLE_COORDINATOR => 'Departmental Coordinator',
        ];
    }

    public function roleLabel(): string
    {
        return $this->roles()[$this->role] ?? ucfirst(str_replace('_', ' ', $this->role));
    }

    public function can(string $permission): bool
    {
        if ($this->role === self::ROLE_SUPER) {
            return true;
        }

        $matrix = [
            self::ROLE_OFFICER => ['clearances', 'payments.view', 'documents', 'placements', 'visits', 'defence', 'reports', 'users', 'departments', 'programs', 'admins'],
            self::ROLE_BURSARY => ['payments.view', 'payments.confirm', 'clearances'],
            self::ROLE_COORDINATOR => ['clearances', 'reports', 'placements', 'departments', 'programs'],
        ];

        return in_array($permission, $matrix[$this->role] ?? [], true);
    }
}
