<?php

namespace app\models;

class Visit extends AppModel
{
    public int $id = 0;
    public ?string $uuid = null;
    public int $placement_id = 0;
    public int $user_id = 0;
    public ?int $officer_id = null;
    public ?string $visit_date = null;
    public ?int $rating = null;
    public ?string $findings = null;
    public ?string $recommendations = null;
    public string $status = 'recorded';
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public static function tableName(): string
    {
        return 'visits';
    }

    public function attributes(): array
    {
        return ['placement_id', 'user_id', 'officer_id', 'visit_date', 'rating', 'findings', 'recommendations', 'status', 'updated_at'];
    }

    public function placement(): ?Placement
    {
        return Placement::find($this->placement_id);
    }

    public function student(): ?User
    {
        return User::find($this->user_id);
    }

    public function officer(): ?Admin
    {
        return $this->officer_id ? Admin::find($this->officer_id) : null;
    }
}
