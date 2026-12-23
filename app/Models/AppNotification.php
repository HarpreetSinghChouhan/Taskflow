<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = [
        'user_id',
        'type',
        'icon',
        'title',
        'message',
        'url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * Store notification URLs as relative paths so they work across environments.
     */
    public function setUrlAttribute(?string $value): void
    {
        $this->attributes['url'] = self::normalizePath($value);
    }

    public static function normalizePath(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            $path = parse_url($value, PHP_URL_PATH) ?: '/';
            $query = parse_url($value, PHP_URL_QUERY);
            $fragment = parse_url($value, PHP_URL_FRAGMENT);

            return $path
                . ($query ? '?' . $query : '')
                . ($fragment ? '#' . $fragment : '');
        }

        return '/' . ltrim($value, '/');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function markAsRead(): void
    {
        if ($this->isUnread()) {
            $this->update(['read_at' => now()]);
        }
    }

    public function markAsUnread(): void
    {
        if (! $this->isUnread()) {
            $this->update(['read_at' => null]);
        }
    }
}
