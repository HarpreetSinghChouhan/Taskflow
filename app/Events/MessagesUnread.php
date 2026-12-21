<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// Notifies the sender in real time when the receiver marks a message back as unread
class MessagesUnread implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $readerId,
        public int $senderId,
        public int $messageId
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.' . $this->senderId)];
    }

    public function broadcastAs(): string
    {
        return 'messages.unread';
    }

    public function broadcastWith(): array
    {
        return [
            'reader_id'  => $this->readerId,
            'message_id' => $this->messageId,
        ];
    }
}
