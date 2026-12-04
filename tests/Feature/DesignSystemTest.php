<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    public function test_reference_page_uses_the_supplied_inbox_with_locally_bundled_assets(): void
    {
        $this->get('/design-system')->assertOk()->assertSee('Q4 Dovecot TLS Rotation')
            ->assertSee('data-design-text-token', false)->assertDontSee('cdn.tailwindcss.com')->assertDontSee('fonts.googleapis.com');
    }

    public function test_login_uses_the_supplied_card_and_connects_its_inputs_to_authentication(): void
    {
        $this->get('/mail/sign-in')->assertOk()->assertSee('Sign in to your mailbox')
            ->assertSee('data-component-id="input-field-icon"', false)
            ->assertSee('name="email"', false)->assertSee('name="password"', false)
            ->assertDontSee('2FA Protected')->assertDontSee('workspace SSO');
    }

    public static function suppliedScreens(): array
    {
        return array_map(fn (string $screen): array => [$screen], [
            'webmail_login', 'webmail_inbox_vertical_split', 'mobile_inbox_dark_mode', 'mailbox_settings',
            'advanced_email_search_results', 'compose_email_full_screen_composer', 'compose_email_floating_undo_send',
            'installation_wizard_step_4_mail_server',
        ]);
    }

    #[DataProvider('suppliedScreens')]
    public function test_reference_views_preserve_the_supplied_layout_and_styling_classes(string $screen): void
    {
        $source = file_get_contents(base_path('design-system/'.$screen.'/code.html'));

        $response = $this->get('/design-system/'.$screen)->assertOk();

        $this->assertSame($this->bodyClasses($source), $this->bodyClasses($response->getContent()));
    }

    public function test_unknown_reference_screen_returns_404(): void
    {
        $this->get('/design-system/unknown')->assertNotFound();
    }

    /** @return list<string> */
    private function bodyClasses(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $classes = [];
        foreach ((new DOMXPath($document))->query('//body//*[@class]') as $element) {
            $classes[] = $element->getAttribute('class');
        }

        return $classes;
    }
}
