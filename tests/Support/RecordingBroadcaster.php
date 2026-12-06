<?php

namespace Tests\Support;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;

/**
 * Authorises channels like the Reverb/Pusher driver, but keeps broadcasts in memory.
 */
class RecordingBroadcaster extends PusherBroadcaster
{
    /** @var array<int, array{channels: array<int, string>, event: string, payload: array<string, mixed>}> */
    public static array $broadcasts = [];

    public function broadcast(array $channels, $event, array $payload = []): void
    {
        static::$broadcasts[] = [
            'channels' => $this->formatChannels($channels),
            'event' => $event,
            'payload' => $payload,
        ];
    }
}
