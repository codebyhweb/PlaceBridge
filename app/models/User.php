<?php

namespace app\models;

class User extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    /** Null until the student supplies it in biodata (office-created accounts start blank). */
    public ?string $email = null;
    public ?string $username = null;
    public string $password = '';
    public ?string $first_name = null;
    public ?string $middle_name = null;
    public ?string $last_name = null;
    public ?string $faculty = null;
    public ?string $level = null;
    public ?string $phone = null;
    public string $account_type = 'student';
    public ?int $department_id = null;
    public ?int $program_id = null;
    public ?string $passport_path = null;
    public ?string $matric_number = null;
    public ?string $programme_name = null;
    public int $status = 1;
    public ?string $last_login_at = null;
    public ?string $profile_completed_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    // Virtual (not persisted) fields used by forms.
    public string $confirmPassword = '';

    public static function tableName(): string
    {
        return 'users';
    }

    public function attributes(): array
    {
        return [
            'email', 'username', 'password', 'first_name', 'middle_name', 'last_name',
            'faculty', 'level', 'phone',
            'account_type', 'department_id', 'program_id',
            'passport_path', 'matric_number', 'programme_name', 'status',
            'last_login_at', 'profile_completed_at', 'updated_at',
        ];
    }

    public function rules(): array
    {
        return [
            // Email is optional at creation: office-created students supply it
            // themselves in the biodata form.
            'password' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 8]],
        ];
    }

    public function setPassword(string $plain): void
    {
        $this->password = password_hash($plain, PASSWORD_DEFAULT);
    }

    public function verifyPassword(string $plain): bool
    {
        return $this->password !== '' && password_verify($plain, $this->password);
    }

    public function fullName(): string
    {
        $parts = array_filter([
            $this->first_name ?? '',
            $this->middle_name ?? '',
            $this->last_name ?? '',
        ], static fn ($p) => trim((string) $p) !== '');

        $name = trim(implode(' ', $parts));
        return $name !== '' ? $name : (string) ($this->email ?? '');
    }

    public function lastName(): string
    {
        $name = trim((string) ($this->last_name ?? ''));
        return $name;
    }

    public function matricNumber(): string
    {
        $matric = trim((string) ($this->matric_number ?? ''));
        return $matric !== '' ? $matric : (string) ($this->username ?? '');
    }

    /** Relative path of the student's passport photograph, or null. */
    public function passportPath(): ?string
    {
        $path = trim((string) ($this->passport_path ?? ''));
        if ($path === '') {
            return null;
        }
        $root = \core\Application::$ROOT_DIR ?? dirname(__DIR__, 2);
        return is_file($root . '/' . ltrim($path, '/')) ? $path : null;
    }

    /** Programme/department name shown on the identity card. */
    public function programmeLabel(): string
    {
        $name = trim((string) ($this->programme_name ?? ''));
        if ($name !== '') {
            return $name;
        }
        return (string) ($this->department()?->name ?? '');
    }

    /** True when the student still has to complete the first-login biodata form. */
    public function needsBiodata(): bool
    {
        if ($this->account_type !== 'student') {
            return false;
        }

        return ($this->profile_completed_at ?? '') === '';
    }

    public function department(): ?Department
    {
        return $this->department_id ? Department::find($this->department_id) : null;
    }

    public function program(): ?Program
    {
        return $this->program_id ? Program::find($this->program_id) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', $this->fullName()) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        return $initials !== '' ? $initials : 'ST';
    }
}
