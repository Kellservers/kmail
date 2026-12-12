<?php

namespace App\Application\Mail;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\UrlAttributeSanitizer;

final class SafeEmailHtml
{
    public function incoming(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new \DOMXPath($document);
        foreach ($xpath->query('//script|//iframe|//frame|//frameset|//object|//embed|//applet|//svg|//math|//form|//input|//button|//textarea|//select|//base|//meta|//link') as $element) {
            $element->parentNode?->removeChild($element);
        }

        foreach ($xpath->query('//*') as $element) {
            foreach (iterator_to_array($element->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                if (str_starts_with($name, 'on') || in_array($name, ['srcdoc', 'srcset', 'action', 'formaction', 'background'], true)) {
                    $element->removeAttribute($attribute->name);
                }
            }

            if ($element->hasAttribute('href')) {
                $href = trim($element->getAttribute('href'));
                if (! preg_match('~^(?:https?://|mailto:|#)~i', $href)) {
                    $element->removeAttribute('href');
                }
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener noreferrer');
            }

            if ($element->hasAttribute('src')) {
                $source = trim($element->getAttribute('src'));
                $isRasterData = preg_match('~^data:image/(?:png|jpeg|gif|webp);base64,[A-Za-z0-9+/=]+$~D', $source);
                $isRemoteImage = preg_match('~^https?://~i', $source) && ! preg_match('~\.svg(?:[?#]|$)~i', $source);
                if ($element->tagName !== 'img' || (! $isRasterData && ! $isRemoteImage)) {
                    $element->removeAttribute('src');
                }
                $element->setAttribute('referrerpolicy', 'no-referrer');
            }
        }

        $head = $document->getElementsByTagName('head')->item(0);
        if (! $head) {
            $head = $document->createElement('head');
            $document->documentElement->insertBefore($head, $document->documentElement->firstChild);
        }
        $policy = $document->createElement('meta');
        $policy->setAttribute('http-equiv', 'Content-Security-Policy');
        $policy->setAttribute('content', "default-src 'none'; script-src 'none'; style-src 'unsafe-inline'; img-src https: http: data:; base-uri 'none'; form-action 'none'");
        $head->insertBefore($policy, $head->firstChild);
        $charset = $document->createElement('meta');
        $charset->setAttribute('charset', 'utf-8');
        $head->insertBefore($charset, $head->firstChild);

        return $document->saveHTML();
    }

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
