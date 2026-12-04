<?php

namespace Tests\Unit;

use App\Application\Mail\MailboxQuota;
use PHPUnit\Framework\TestCase;

class MailboxQuotaTest extends TestCase
{
    public function test_storage_units_are_converted_to_bytes_and_message_counts_are_ignored(): void
    {
        $quota = (new MailboxQuota)->parse([['QUOTAROOT', 'INBOX', 'root'], ['QUOTA', 'root', ['MESSAGE', '40', '1000', 'STORAGE', '256', '1024']]]);
        $this->assertTrue($quota['supported']);
        $this->assertSame(262144, $quota['used_bytes']);
        $this->assertSame(1048576, $quota['limit_bytes']);
        $this->assertSame(25.0, $quota['percent']);
    }

    public function test_multiple_roots_use_the_most_restrictive_quota_without_summing_shared_usage(): void
    {
        $quota = (new MailboxQuota)->parse([['QUOTAROOT', 'INBOX', 'user', 'shared'], ['QUOTA', 'user', ['STORAGE', 10, 100]], ['QUOTA', 'shared', ['STORAGE', 80, 100]], ['QUOTA', 'other-user', ['STORAGE', 1000, 100]]]);
        $this->assertSame(81920, $quota['used_bytes']);
        $this->assertSame(80.0, $quota['percent']);
    }

    public function test_zero_limits_over_quota_and_unavailable_resources_are_not_fabricated(): void
    {
        $parser = new MailboxQuota;
        $quota = $parser->parse([['QUOTAROOT', 'INBOX', ''], ['QUOTA', '', ['STORAGE', 10, 0]]]);
        $this->assertSame(0, $quota['limit_bytes']);
        $this->assertSame(100.0, $quota['percent']);
        $this->assertFalse($parser->parse([['QUOTAROOT', 'INBOX', ''], ['QUOTA', '', ['MESSAGE', 10, 100]]])['supported']);
        $this->assertFalse($parser->parse([['QUOTAROOT', 'INBOX', ''], ['QUOTA', '', ['STORAGE', -1, 100]]])['supported']);
        $this->assertFalse($parser->parse([])['supported']);
        $this->assertSame(120.0, $parser->parse([['QUOTAROOT', 'INBOX', ''], ['QUOTA', '', ['STORAGE', 120, 100]]])['percent']);
    }
}
