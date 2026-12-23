<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// Notifies the receiver in real time when the sender deletes a message
class MessageDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $receiverId,
        public int $messageId,
        public int $senderId
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.' . $this->receiverId)];
    }

    public function broadcastAs(): string
    {
        return 'message.deleted';
    }

    public function broadcastWith(): array
    {
        return [
            'id'        => $this->messageId,
            'sender_id' => $this->senderId,
        ];
    }
}
