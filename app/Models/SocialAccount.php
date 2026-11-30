<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialAccount extends Model
{
    protected $fillable = [
        'provider',
        'external_id',
        'profile_id',
        'platform',
        'username',
        'display_name',
        'avatar_url',
        'status',
        'expired_reason',
        'expired_at',
        'token_expires_at',
        'permission_issues',
        'raw_payload',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'expired_at' => 'datetime',
            'token_expires_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'permission_issues' => 'array',
            'raw_payload' => 'array',
        ];
    }

    public function contentPlatforms(): HasMany
    {
        return $this->hasMany(MarketingContentPlatform::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(MarketingPublication::class);
    }

    public function label(): string
    {
        $name = $this->display_name ?: ($this->username ? '@'.$this->username : $this->external_id);

        return ucfirst($this->platform).' · '.$name;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expired_at === null;
    }
}
