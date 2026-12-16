<?php

declare(strict_types=1);

namespace App\Services\Content;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list HTML sanitizer for CMS rich text (pages, blog posts, FAQ answers).
 * Unknown tags are unwrapped (their text kept); script-like tags are dropped with their content;
 * only listed attributes survive, and links / images accept http(s), mailto, tel, relative and #anchors only.
 * "class" survives only with the site's article styles (callout, table-wrap…) and Font Awesome icon names.
 */
class HtmlSanitizer
{
    /** @var array<string, list<string>> tag => allowed attributes */
    private const TAGS = [
        'p' => [], 'br' => [], 'hr' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'], 'h5' => [], 'h6' => [],
        'ul' => [], 'ol' => ['start'], 'li' => [], 'blockquote' => ['cite'], 'pre' => [], 'code' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['scope', 'colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'span' => [], 'div' => [], 'sup' => [], 'sub' => [], 'small' => [], 'mark' => [],
    ];

    /** Classes from style.css that article content may use (anything else is dropped). */
    private const CLASSES = [
        'lead-para', 'callout', 'callout-info', 'callout-warn', 'table-wrap', 'article-note', 'article-checks', 'article-steps',
        'article-table', 'article-quote', 'article-figure', 'key-takeaways', 'fa-solid', 'fa-regular', 'fa-brands',
    ];

    /** Tags removed together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'frame', 'frameset'];

    /** FAQ answers: inline formatting, lists and links only. */
    public const BASIC = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a'];

    /** @param list<string>|null $only restrict to a subset of the allowed tags */
    public function clean(?string $html, ?array $only = null): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $allowed = $only === null ? self::TAGS : array_intersect_key(self::TAGS, array_flip($only));

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__root');

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->walk($root, $allowed);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** @param array<string, list<string>> $allowed */
    private function walk(DOMNode $node, array $allowed): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue; // text
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }

            $this->walk($child, $allowed);

            if (! array_key_exists($tag, $allowed)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            $this->cleanAttributes($child, $tag, $allowed[$tag]);
        }
    }

    /** @param list<string> $keep */
    private function cleanAttributes(DOMElement $el, string $tag, array $keep): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);

            if ($name === 'class') {
                $tokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $safe = array_filter($tokens, fn (string $t): bool => in_array($t, self::CLASSES, true) || preg_match('/^fa-[a-z0-9-]{1,40}$/', $t) === 1);
                $safe === [] ? $el->removeAttribute($attr->name) : $el->setAttribute('class', implode(' ', $safe));

                continue;
            }

            $ok = in_array($name, $keep, true) && match ($name) {
                'href' => $this->safeUrl($value, true),
                'src' => $this->safeUrl($value, false),
                'cite' => $this->safeUrl($value, false),
                'target' => in_array($value, ['_blank', '_self'], true),
                'width', 'height', 'colspan', 'rowspan', 'start' => ctype_digit($value),
                'loading' => in_array($value, ['lazy', 'eager'], true),
                'scope' => in_array($value, ['row', 'col'], true),
                'id' => (bool) preg_match('/^[A-Za-z][\w-]{0,60}$/', $value),
                default => true,
            };

            if (! $ok) {
                $el->removeAttribute($attr->name);
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function safeUrl(string $url, bool $link): bool
    {
        $url = preg_replace('/[\x00-\x20]+/', '', $url) ?? '';

        if ($url === '' || str_starts_with($url, '//')) {
            return false;
        }

        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme === '') {
            return ! str_contains($url, ':'); // relative like "images/x.png"
        }

        return in_array($scheme, $link ? ['http', 'https', 'mailto', 'tel'] : ['http', 'https'], true);
    }
}
