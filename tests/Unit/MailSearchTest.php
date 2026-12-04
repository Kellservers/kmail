<?php

namespace Tests\Unit;

use App\Application\Mail\MailSearch;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MailSearchTest extends TestCase
{
    public function test_quoted_operators_and_plain_terms_form_validated_search_criteria(): void
    {
        $criteria = (new MailSearch)->parse('from:person@example.test subject:"Quarterly report" is:unread after:2026-01-01 larger:1024 invoice');
        $this->assertSame(['field' => 'subject', 'value' => 'Quarterly report'], $criteria[1]);
        $this->assertSame(['field' => 'text', 'value' => 'invoice'], $criteria[5]);
    }

    public function test_invalid_operators_dates_and_control_characters_are_rejected(): void
    {
        foreach (['raw:STORE', 'before:2026-02-31', "hello\r\nUID MOVE", 'is:deleted', 'larger:-1', 'subject:"unclosed'] as $input) {
            try {
                (new MailSearch)->parse($input);
                $this->fail('Invalid search must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('q', $exception->errors());
            }
        }
    }
}
