<?php

namespace App\Application\Mail;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

final class SafeEditorStyle implements AttributeSanitizerInterface
{
    /** @return list<string> */
    public function getSupportedElements(): ?array
    {
        return ['span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
    }

    /** @return list<string> */
    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $styles = [];
        foreach (explode(';', $value) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$property, $setting] = array_map(fn (string $part): string => strtolower(trim($part)), $parts);
            if ($property === 'text-align' && in_array($setting, ['left', 'center', 'right', 'justify'], true)) {
                $styles[$property] = $setting;
            } elseif ($property === 'color' && preg_match('/^(#[a-f0-9]{3}|#[a-f0-9]{6}|#[a-f0-9]{8}|rgba?\([0-9.,%\s]+\)|black|white|red|green|blue|navy|purple|gray|transparent)$/D', $setting)) {
                $styles[$property] = $setting;
            }
        }

        return $styles ? implode('; ', array_map(fn (string $property, string $setting): string => $property.': '.$setting, array_keys($styles), $styles)) : null;
    }
}
