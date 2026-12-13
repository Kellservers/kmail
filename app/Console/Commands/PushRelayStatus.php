<?php

namespace App\Console\Commands;

use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\PushRelay;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PushRelayStatus extends Command
{
    protected $signature = 'mobile:relay-status';

    protected $description = 'Check relay hosting, sender configuration, and database readiness without exposing secrets';

    public function handle(FirebaseMessaging $messaging, PushRelay $relay): int
    {
        $host = config('push-relay.host_enabled') === true;
        $sender = $messaging->directReady();
        $projectMatches = $messaging->projectId() === config('push-relay.project_id');
        $database = false;
        try {
            DB::table('push_relay_installations')->limit(1)->exists();
            DB::table('push_relay_registrations')->limit(1)->exists();
            $database = true;
        } catch (\Throwable) {
        }
        $this->table(['Check', 'Status'], [
            ['Relay host', $host ? 'Enabled' : 'Disabled'],
            ['Sender authentication', config('services.firebase.workload_identity') === true ? 'Cloud runtime identity' : 'Server environment credential'],
            ['Sender configured', $sender ? 'Yes' : 'No'],
            ['Sender project matches relay', $projectMatches ? 'Yes' : 'No'],
            ['Relay database migrated', $database ? 'Yes' : 'No'],
            ['Installation relay connection', $relay->configured() ? 'Configured' : 'Not configured'],
        ]);

        return ($host ? $sender && $database && $projectMatches : $messaging->ready()) ? self::SUCCESS : self::FAILURE;
    }
}
