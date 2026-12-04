<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:wake-snoozed-mail')]
#[Description('Command description')]
class WakeSnoozedMail extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
