<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// Sends a real-time task notification toast to a user's open dashboard
class TaskNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public array $payload, public int $receiverId) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.' . $this->receiverId)];
    }

    public function broadcastAs(): string
    {
        return 'task.notification';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
