<?php

namespace App\Support;

class CrmHtml
{
    private const ALLOWED = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'a', 'img', 'h1', 'h2', 'h3', 'blockquote', 'span', 'div',
    ];

    public static function sanitize(string $html): string
    {
        $html = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/i', '', $html) ?? $html;
        $html = preg_replace('/<(script|style|iframe|object|embed|form)\b[^>]*>[\s\S]*?<\/\1>/i', '', $html) ?? $html;
        $html = preg_replace('/<\/?(?:script|style|iframe|object|embed|form)\b[^>]*>/i', '', $html) ?? $html;

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="crm-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('crm-root');
        if (! $root) {
            return '';
        }

        self::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    public static function plain(string $html): string
    {
        $text = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\/(?:p|div|li|h1|h2|h3|blockquote)>/i', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    public static function isEmpty(string $html): bool
    {
        if (self::plain($html) !== '') {
            return false;
        }

        return ! preg_match('/<img\b/i', $html);
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMText) {
                continue;
            }

            if (! $child instanceof \DOMElement) {
                $child->parentNode?->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);
            if (! in_array($tag, self::ALLOWED, true)) {
                self::cleanNode($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
            self::cleanNode($child);

            if ($tag === 'img' && ! $child->hasAttribute('src')) {
                $node->removeChild($child);
            }
            if ($tag === 'a' && ! $child->hasAttribute('href')) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(\DOMElement $el, string $tag): void
    {
        $keep = [];

        if ($tag === 'a') {
            $href = trim($el->getAttribute('href'));
            if (preg_match('#^(https?:|mailto:)#i', $href)) {
                $keep['href'] = $href;
                $keep['rel'] = 'noopener noreferrer';
                $keep['target'] = '_blank';
            }
        }

        if ($tag === 'img') {
            $src = trim($el->getAttribute('src'));
            if (preg_match('#^https?://#i', $src)) {
                $keep['src'] = $src;
                $keep['alt'] = $el->getAttribute('alt');
            }
        }

        $style = self::safeStyle($el->getAttribute('style'));
        $align = strtolower($el->getAttribute('align'));
        if ($style === '' && in_array($align, ['left', 'center', 'right', 'justify'], true)) {
            $style = 'text-align: '.$align;
        }
        if ($el->getAttribute('class') !== '') {
            $classes = preg_split('/\s+/', $el->getAttribute('class')) ?: [];
            foreach ($classes as $class) {
                if (preg_match('/^ql-align-(center|right|justify)$/', $class, $m) && ! str_contains($style, 'text-align')) {
                    $style = trim($style.'; text-align: '.$m[1], '; ');
                }
            }
        }
        if ($style !== '') {
            $keep['style'] = $style;
        }

        while ($el->attributes->length > 0) {
            $el->removeAttribute($el->attributes->item(0)->name);
        }
        foreach ($keep as $name => $value) {
            $el->setAttribute($name, $value);
        }
    }

    private static function safeStyle(string $style): string
    {
        $safe = [];
        foreach (explode(';', $style) as $part) {
            if (! str_contains($part, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $part, 2));
            $prop = strtolower($prop);
            $value = strtolower($value);
            if ($prop === 'text-align' && in_array($value, ['left', 'center', 'right', 'justify'], true)) {
                $safe[] = 'text-align: '.$value;
            }
            if (in_array($prop, ['color', 'background-color'], true) && preg_match('/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', $value)) {
                $safe[] = $prop.': '.$value;
            }
            if ($prop === 'max-width' && $value === '100%') {
                $safe[] = 'max-width: 100%';
            }
            if ($prop === 'height' && $value === 'auto') {
                $safe[] = 'height: auto';
            }
        }

        return implode('; ', $safe);
    }
}
