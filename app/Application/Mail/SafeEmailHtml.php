<?php

namespace App\Application\Mail;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\UrlAttributeSanitizer;

final class SafeEmailHtml
{
    public function sanitize(string $html, bool $allowImages = false, bool $allowInlineImages = false, bool $allowDataImages = false): string
    {
        $config = (new HtmlSanitizerConfig)->allowSafeElements()->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowAttribute('style', ['span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'])->withAttributeSanitizer(new SafeEditorStyle)
            ->allowRelativeLinks(false)->dropElement('style')->dropElement('iframe')
            ->dropElement('script')->dropElement('form')->forceAttribute('a', 'rel', 'noopener noreferrer')->forceAttribute('a', 'target', '_blank');

        if ($allowImages || $allowInlineImages || $allowDataImages) {
            $config = $config->allowElement('img', ['src', 'alt', 'width', 'height'])->allowMediaSchemes([...($allowImages ? ['https'] : []), ...($allowInlineImages ? ['cid'] : []), ...($allowDataImages ? ['data'] : [])])->withAttributeSanitizer(new SafeMailImageSource)->allowRelativeMedias(false)->forceAttribute('img', 'referrerpolicy', 'no-referrer')->dropAttribute('srcset', '*');
        } else {
            $config = $config->dropElement('img');
        }

        if ($allowInlineImages) {
            foreach ($config->getAttributeSanitizers() as $attributeSanitizer) {
                if ($attributeSanitizer instanceof UrlAttributeSanitizer) {
                    $config = $config->withoutAttributeSanitizer($attributeSanitizer)->withAttributeSanitizer(new SafeInlineUrl($attributeSanitizer));
                }
            }
        }

        return preg_replace_callback('/<img\b[^>]*>/i', static fn (array $match): string => preg_match('/\bsrc="[^"]+"/i', $match[0]) ? $match[0] : '', (new HtmlSanitizer($config))->sanitize(mb_substr($html, 0, $allowDataImages ? 7000000 : 200000)));
    }
}
