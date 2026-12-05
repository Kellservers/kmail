<?php

namespace App\Application\Mail;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\UrlAttributeSanitizer;

final class SafeInlineUrl implements AttributeSanitizerInterface
{
    public function __construct(private UrlAttributeSanitizer $delegate) {}

    public function getSupportedElements(): ?array
    {
        return $this->delegate->getSupportedElements();
    }

    public function getSupportedAttributes(): ?array
    {
        return $this->delegate->getSupportedAttributes();
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($element === 'img' && $attribute === 'src' && preg_match('/^cid:kmail-[a-f0-9-]{36}@kmail\.local$/D', $value)) {
            return $value;
        }

        return $this->delegate->sanitizeAttribute($element, $attribute, $value, $config);
    }
}
