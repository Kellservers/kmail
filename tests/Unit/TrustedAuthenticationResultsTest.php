<?php

namespace Tests\Unit;

use App\Application\Mail\TrustedAuthenticationResults;
use PHPUnit\Framework\TestCase;

class TrustedAuthenticationResultsTest extends TestCase
{
    public function test_only_explicitly_trusted_delivery_results_are_accepted(): void
    {
        $headers = "Received: from sender.test by mx.example.test; now\r\nAuthentication-Results: mx.example.test; spf=pass; dkim=pass; dmarc=fail\r\n";
        $parser = new TrustedAuthenticationResults;
        $this->assertFalse($parser->parse($headers, [])['trusted']);
        $trusted = $parser->parse($headers, ['mx.example.test']);
        $this->assertTrue($trusted['trusted']);
        $this->assertSame('pass', $trusted['spf']);
        $this->assertSame('fail', $trusted['dmarc']);
        $this->assertFalse($parser->parse(str_replace('by mx.example.test', 'by attacker.test', $headers), ['mx.example.test'])['trusted']);
    }

    public function test_untrusted_first_results_and_results_below_another_hop_are_not_promoted(): void
    {
        $headers = "Received: from sender.test by mx.example.test; now\r\nAuthentication-Results: attacker.test; spf=pass; dkim=pass\r\nAuthentication-Results: mx.example.test; spf=pass; dkim=pass";
        $this->assertFalse((new TrustedAuthenticationResults)->parse($headers, ['mx.example.test'])['trusted']);
        $headers = "Received: from sender.test by mx.example.test; now\r\nReceived: from attacker.test by sender.test; now\r\nAuthentication-Results: mx.example.test; spf=pass; dkim=pass";
        $this->assertFalse((new TrustedAuthenticationResults)->parse($headers, ['mx.example.test'])['trusted']);
    }
}
