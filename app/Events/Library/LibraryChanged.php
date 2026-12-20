<?php

namespace App\Events\Library;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class LibraryChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public function __construct(public string $userId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("user.{$this->userId}");
    }

    public function broadcastAs(): string
    {
        return 'library.changed';
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
