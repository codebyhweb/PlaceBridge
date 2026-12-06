<?php

namespace app\models;

class ActivityLog extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public string $actor_type = 'admin';
    public ?int $actor_id = null;
    public string $action = '';
    public ?string $subject_type = null;
    public ?int $subject_id = null;
    public ?string $description = null;
    public ?string $created_at = null;

    public static function tableName(): string
    {
        return 'activity_logs';
    }

    public function attributes(): array
    {
        return ['actor_type', 'actor_id', 'action', 'subject_type', 'subject_id', 'description'];
    }

    public function save(): bool
    {
        // activity_logs is append-only: never bumps updated_at.
        return parent::save();
    }

    public static function log(string $action, ?string $description = null, ?string $subjectType = null, ?int $subjectId = null): void
    {
        $actor = \core\AuthGuard::admin();
        $entry = new self();
        $entry->actor_type = $actor ? 'admin' : 'system';
        $entry->actor_id = $actor?->id ?: null;
        $entry->action = $action;
        $entry->subject_type = $subjectType;
        $entry->subject_id = $subjectId;
        $entry->description = $description;
        $entry->save();
    }

    public static function recent(int $limit = 8): array
    {
        return db()->table(self::tableName())->orderBy('id', 'DESC')->limit($limit)->get();
    }

    public function actorName(): string
    {
        if ($this->actor_type === 'admin' && $this->actor_id) {
            $admin = Admin::find($this->actor_id);
            return $admin?->name ?? 'Administrator';
        }
        return 'System';
    }
}
