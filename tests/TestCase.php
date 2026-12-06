<?php

namespace Tests;

use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Pusher\Pusher;
use Tests\Support\RecordingBroadcaster;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        /** @var Application $app */
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        // Broadcasts are recorded in memory instead of being sent to a Reverb server.
        $app->booting(function (Application $app): void {
            $app['config']->set('broadcasting.default', 'recording');
            $app['config']->set('broadcasting.connections.recording', ['driver' => 'recording']);
            $app->make(BroadcastManager::class)->extend('recording', fn () => new RecordingBroadcaster(
                new Pusher('test-key', 'test-secret', 'test-app')
            ));
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        RecordingBroadcaster::$broadcasts = [];

        // TEST_TODAY=2026-03-13 runs the suite as if it were that day, 09:00.
        if ($today = getenv('TEST_TODAY')) {
            $this->travelTo(Carbon::parse($today)->setTime(9, 0));
        }
    }
}
