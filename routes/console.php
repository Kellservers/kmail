<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('kmail:process-scheduled')->everyTenSeconds()->withoutOverlapping();

Schedule::command('kmail:wake-snoozed')->everyMinute()->withoutOverlapping();

Schedule::command('kmail:clean-attachments')->daily()->withoutOverlapping();

Schedule::command('mobile:prune')->hourly()->withoutOverlapping();

Schedule::command('mobile:notify')->everyMinute()->withoutOverlapping(5)->runInBackground();

Schedule::call(function (): void {
    if (config('push-relay.host_enabled') === true) {
        DB::table('push_relay_registrations')->where('expires_at', '<=', now())->delete();
    }
})->name('mobile:relay-prune')->daily()->withoutOverlapping();
