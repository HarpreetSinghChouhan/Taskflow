<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['sender_id', 'receiver_id', 'task_id', 'body', 'read_at', 'edited_at'];

    protected function casts(): array
    {
        return [
            'read_at'   => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }

    public function task()
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }

    // Messages exchanged between two users, in both directions
    public function scopeBetween($query, int $a, int $b)
    {
        return $query->where(fn ($w) => $w
            ->where(fn ($q) => $q->where('sender_id', $a)->where('receiver_id', $b))
            ->orWhere(fn ($q) => $q->where('sender_id', $b)->where('receiver_id', $a)));
    }
}