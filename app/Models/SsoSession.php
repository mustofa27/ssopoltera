<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SsoSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'application_id',
        'session_token',
        'access_token_hash',
        'refresh_token_hash',
        'token_preview',
        'scopes',
        'expires_at',
        'ip_address',
        'user_agent',
        'last_activity',
    ];

    protected $casts = [
        'scopes' => 'array',
        'expires_at' => 'datetime',
        'last_activity' => 'datetime',
    ];

    protected $hidden = [
        'session_token',
        'access_token_hash',
        'refresh_token_hash',
    ];

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function makePreview(string $plainToken): string
    {
        if (strlen($plainToken) <= 12) {
            return $plainToken;
        }

        return substr($plainToken, 0, 8).'...'.substr($plainToken, -4);
    }

    /**
     * Get the user that owns the session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the application associated with the session.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * Check if the session is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Check if the session is active.
     */
    public function isActive(): bool
    {
        return ! $this->isExpired();
    }
}
