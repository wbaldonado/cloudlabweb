<?php

namespace App\Support;

class CrmHtml
{
    private const ALLOWED = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'a', 'img', 'h1', 'h2', 'h3', 'blockquote', 'span', 'div',
    ];

    private const EMAIL_ALLOWED = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'a', 'img', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'span', 'div',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'hr', 'center',
        'style', 'font',
    ];

    public static function sanitize(string $html): string
    {
        return self::clean($html, false);
    }

    public static function sanitizeEmail(string $html): string
    {
        return self::clean($html, true);
    }

    private static function clean(string $html, bool $email): string
    {
        $html = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/i', '', $html) ?? $html;
        $blocked = $email
            ? 'script|iframe|object|embed|form|link|meta'
            : 'script|style|iframe|object|embed|form';
        $html = preg_replace('/<('.$blocked.')\b[^>]*>[\s\S]*?<\/\1>/i', '', $html) ?? $html;
        $html = preg_replace('/<\/?(?:'.$blocked.')\b[^>]*>/i', '', $html) ?? $html;

        if ($email) {
            $html = self::extractEmailDocument($html);
        }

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

        self::cleanNode($root, $email);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private static function extractEmailDocument(string $html): string
    {
        if (! preg_match('/<body\b[^>]*>([\s\S]*?)<\/body>/i', $html, $bodyMatch)) {
            return $html;
        }

        $styles = '';
        if (preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $html, $styleMatch)) {
            $styles = implode("\n", $styleMatch[0]);
        }

        return trim($styles."\n".$bodyMatch[1]);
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

    public static function fillContact(string $text, \App\Models\CRM\Contact $contact, bool $escapeHtml): string
    {
        $contact->loadMissing('company');
        $values = [
            'name' => (string) $contact->full_name,
            'nombre' => (string) $contact->full_name,
            'first_name' => (string) $contact->first_name,
            'company' => (string) ($contact->company?->name ?? ''),
            'empresa' => (string) ($contact->company?->name ?? ''),
            'email' => (string) ($contact->email ?? ''),
            'cargo' => (string) ($contact->job_title ?? ''),
        ];

        foreach ($values as $key => $value) {
            $replacement = $escapeHtml ? e($value) : $value;
            $text = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], $replacement, $text);
        }

        return $text;
    }

    public static function ensureContactDetails(string $html, \App\Models\CRM\Contact $contact): string
    {
        $contact->loadMissing('company');
        $name = trim((string) $contact->full_name);
        $company = trim((string) ($contact->company?->name ?? ''));
        $email = trim((string) ($contact->email ?? ''));
        $plain = self::plain($html);

        $hasName = $name !== '' && str_contains($plain, $name);
        $hasCompany = $company === '' || str_contains($plain, $company);
        if ($hasName && $hasCompany) {
            return $html;
        }

        $lines = [];
        if ($name !== '') {
            $lines[] = '<strong>'.e($name).'</strong>';
        }
        if ($company !== '') {
            $lines[] = e($company);
        }
        if ($email !== '') {
            $lines[] = e($email);
        }
        if ($lines === []) {
            return $html;
        }

        return '<p>'.implode('<br>', $lines).'</p>'.$html;
    }

    public static function isEmpty(string $html): bool
    {
        if (self::plain($html) !== '') {
            return false;
        }

        return ! preg_match('/<img\b/i', $html);
    }

    private static function cleanNode(\DOMNode $node, bool $email = false): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        $allowed = $email ? self::EMAIL_ALLOWED : self::ALLOWED;

        foreach ($children as $child) {
            if ($child instanceof \DOMText) {
                continue;
            }

            if (! $child instanceof \DOMElement) {
                $child->parentNode?->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);
            if (! in_array($tag, $allowed, true)) {
                self::cleanNode($child, $email);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            if ($tag === 'style') {
                $child->textContent = self::safeCssBlock($child->textContent);
                self::stripAttributes($child);
                continue;
            }

            self::cleanAttributes($child, $tag, $email);
            self::cleanNode($child, $email);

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

    private static function cleanAttributes(\DOMElement $el, string $tag, bool $email = false): void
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
                if ($email) {
                    foreach (['width', 'height'] as $size) {
                        $value = trim($el->getAttribute($size));
                        if (preg_match('/^\d{1,4}%?$/', $value)) {
                            $keep[$size] = $value;
                        }
                    }
                }
            }
        }

        if ($email) {
            $keep = array_merge($keep, self::emailAttributes($el, $tag));
        }

        $style = self::safeStyle($el->getAttribute('style'), $email);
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

        self::stripAttributes($el);
        foreach ($keep as $name => $value) {
            $el->setAttribute($name, $value);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function emailAttributes(\DOMElement $el, string $tag): array
    {
        $keep = [];
        $map = [
            'table' => ['width', 'cellpadding', 'cellspacing', 'border', 'align', 'bgcolor', 'role'],
            'tr' => ['align', 'valign', 'bgcolor'],
            'td' => ['width', 'height', 'align', 'valign', 'bgcolor', 'colspan', 'rowspan'],
            'th' => ['width', 'height', 'align', 'valign', 'bgcolor', 'colspan', 'rowspan'],
            'font' => ['color', 'face', 'size'],
        ];

        foreach ($map[$tag] ?? [] as $name) {
            $value = trim($el->getAttribute($name));
            if ($value === '') {
                continue;
            }
            if (in_array($name, ['width', 'height', 'cellpadding', 'cellspacing', 'border', 'colspan', 'rowspan', 'size'], true)
                && ! preg_match('/^\d{1,4}%?$/', $value)) {
                continue;
            }
            if (in_array($name, ['align', 'valign'], true)
                && ! in_array(strtolower($value), ['left', 'center', 'right', 'justify', 'top', 'middle', 'bottom'], true)) {
                continue;
            }
            if ($name === 'bgcolor' && ! preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', $value)) {
                continue;
            }
            if ($name === 'color' && ! preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', $value)) {
                continue;
            }
            if ($name === 'face' && ! preg_match('/^[a-z0-9 ,\'"-]+$/i', $value)) {
                continue;
            }
            if ($name === 'role' && ! preg_match('/^[a-z]+$/i', $value)) {
                continue;
            }
            $keep[$name] = $value;
        }

        return $keep;
    }

    private static function stripAttributes(\DOMElement $el): void
    {
        while ($el->attributes->length > 0) {
            $el->removeAttribute($el->attributes->item(0)->name);
        }
    }

    private static function safeCssBlock(string $css): string
    {
        $css = preg_replace('/@import[^;]+;/i', '', $css) ?? $css;
        $css = preg_replace('/expression\s*\(/i', '', $css) ?? $css;
        $css = preg_replace('/javascript\s*:/i', '', $css) ?? $css;
        $css = preg_replace('/behavior\s*:/i', '', $css) ?? $css;
        $css = preg_replace('/-moz-binding\s*:/i', '', $css) ?? $css;

        return $css;
    }

    private static function safeStyle(string $style, bool $email = false): string
    {
        $safe = [];
        $emailProps = [
            'text-align', 'color', 'background-color', 'background', 'font-family', 'font-size',
            'font-weight', 'font-style', 'text-decoration', 'line-height', 'letter-spacing',
            'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
            'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
            'width', 'max-width', 'height', 'border', 'border-top', 'border-right',
            'border-bottom', 'border-left', 'border-collapse', 'display', 'vertical-align',
        ];

        foreach (explode(';', $style) as $part) {
            if (! str_contains($part, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $part, 2));
            $prop = strtolower($prop);
            $rawValue = $value;
            $value = strtolower($value);

            if (preg_match('/expression|javascript|behavior|url\s*\(/i', $rawValue)) {
                continue;
            }

            if (! $email) {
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
                continue;
            }

            if (in_array($prop, $emailProps, true) && preg_match('/^[a-z0-9#(),.%\s\'"-]+$/i', $rawValue)) {
                $safe[] = $prop.': '.$rawValue;
            }
        }

        return implode('; ', $safe);
    }
}
