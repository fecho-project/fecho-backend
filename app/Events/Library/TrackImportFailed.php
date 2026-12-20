<?php

namespace App\Events\Library;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class TrackImportFailed implements ShouldBroadcast
{
    public function __construct(
        public string $userId,
        public string $name,
        public string $author,
        public string $sourceType,
        public string $sourceId,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("user.{$this->userId}");
    }

    public function broadcastAs(): string
    {
        return 'track.import_failed';
    }

    public function broadcastWith(): array
    {
        return [
            'name'        => $this->name,
            'author'      => $this->author,
            'source_type' => $this->sourceType,
            'source_id'   => $this->sourceId,
        ];
    }
}
