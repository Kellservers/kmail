<?php

namespace App\Application\Mail;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class SafeEmailHtml
{
    public function sanitize(string $html, bool $allowImages = false): string
    {
        $config = (new HtmlSanitizerConfig)->allowSafeElements()->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowAttribute('style', ['span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'])->withAttributeSanitizer(new SafeEditorStyle)
            ->allowRelativeLinks(false)->dropElement('style')->dropElement('iframe')
            ->dropElement('script')->dropElement('form')->forceAttribute('a', 'rel', 'noopener noreferrer')->forceAttribute('a', 'target', '_blank');

        if ($allowImages) {
            $config = $config->allowElement('img', ['src', 'alt', 'width', 'height'])->allowMediaSchemes(['https'])->allowRelativeMedias(false)->forceAttribute('img', 'referrerpolicy', 'no-referrer')->dropAttribute('srcset', '*');
        } else {
            $config = $config->dropElement('img');
        }

        return (new HtmlSanitizer($config))->sanitize(mb_substr($html, 0, 200000));
    }
}
