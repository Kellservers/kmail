<?php

namespace Tests\Feature\Installation;

use Tests\TestCase;

class InstallerAccessTest extends TestCase
{
    public function test_cli_template_omits_nested_credentials(): void
    {
        config(['mailservers.profiles.default.imap.password' => 'must-not-be-printed']);

        $this->artisan('webmail:install', ['--template' => true])->doesntExpectOutputToContain('must-not-be-printed')->assertSuccessful();
    }
}
