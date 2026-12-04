<?php

namespace Tests\Unit;

use App\Application\Mail\MailFolderResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MailFolderResolverTest extends TestCase
{
    public function test_special_use_flags_take_precedence_over_english_names(): void
    {
        $folders = ['Trash' => ['delimiter' => '/', 'flags' => []], 'Papierkorb' => ['delimiter' => '/', 'flags' => ['\\Trash']]];
        $this->assertSame('Papierkorb', (new MailFolderResolver)->path($folders, 'trash'));
    }

    public function test_nested_aliases_are_supported_and_nonselectable_folders_are_ignored(): void
    {
        $folders = ['Archive' => ['delimiter' => '/', 'flags' => ['\\NoSelect']], 'INBOX/Archives' => ['delimiter' => '/', 'flags' => []]];
        $this->assertSame('INBOX/Archives', (new MailFolderResolver)->path($folders, 'archive'));
        $this->assertNull((new MailFolderResolver)->path($folders, 'spam'));
    }

    public function test_ambiguous_special_use_folders_require_explicit_mapping(): void
    {
        $this->expectException(HttpException::class);
        (new MailFolderResolver)->path(['One' => ['delimiter' => '/', 'flags' => ['\\Trash']], 'Two' => ['delimiter' => '/', 'flags' => ['\\Trash']]], 'trash');
    }
}
