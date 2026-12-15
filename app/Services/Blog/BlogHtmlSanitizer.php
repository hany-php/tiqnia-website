<?php

declare(strict_types=1);

namespace App\Services\Blog;

use DOMDocument;
use DOMElement;
use DOMNode;

final class BlogHtmlSanitizer
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'p', 'h2', 'h3', 'h4',
        'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u',
        'code', 'pre', 'blockquote', 'hr', 'br',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'a', 'img',
    ];

    /** @var list<string> */
    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'form', 'input', 'textarea', 'button',
        'select', 'option', 'meta', 'link', 'base', 'applet',
    ];

    /**
     * Sanitizes rich HTML strictly against an allowlist of structural tags and safe URLs.
     */
    public function sanitize(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        $doc = $this->loadFragment($raw);
        $root = $doc->getElementById('tiqnia-blog-root');

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($root, $doc);

        return $this->innerHtml($root, $doc);
    }

    /**
     * Sanitizes HTML, injects deterministic safe anchor IDs into h2/h3 headings, and returns TOC entries.
     *
     * @return array{html: string, toc: list<array{id: string, text: string, level: int}>}
     */
    public function renderWithToc(?string $html): array
    {
        $safeHtml = $this->sanitize($html);
        if ($safeHtml === '') {
            return ['html' => '', 'toc' => []];
        }

        $doc = $this->loadFragment($safeHtml);
        $root = $doc->getElementById('tiqnia-blog-root');

        if (! $root instanceof DOMElement) {
            return ['html' => $safeHtml, 'toc' => []];
        }

        $toc = [];
        $counter = 0;

        foreach ($root->getElementsByTagName('*') as $element) {
            $tag = strtolower($element->tagName);
            if ($tag !== 'h2' && $tag !== 'h3') {
                continue;
            }

            $text = trim(preg_replace('/\s+/', ' ', $element->textContent) ?? '');
            if ($text === '') {
                continue;
            }

            $counter++;
            $anchorId = 'section-'.$counter;
            $element->setAttribute('id', $anchorId);
            $toc[] = [
                'id' => $anchorId,
                'text' => $text,
                'level' => $tag === 'h2' ? 2 : 3,
            ];
        }

        return [
            'html' => $this->innerHtml($root, $doc),
            'toc' => $toc,
        ];
    }

    public function estimateReadingTime(?string $html): int
    {
        $plain = trim(strip_tags((string) $html));
        if ($plain === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);
        $wordCount = is_array($words) ? count($words) : 0;

        return max(1, (int) ceil($wordCount / 200));
    }

    private function loadFragment(string $html): DOMDocument
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="tiqnia-blog-root">'
            .$html
            .'</div></body></html>';

        $doc->loadHTML('<?xml encoding="UTF-8"?>'.$wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        return $doc;
    }

    private function sanitizeChildren(DOMNode $parent, DOMDocument $doc): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            // Convert h1 inside article body down to h2 to preserve single-H1 SEO semantics.
            if ($tag === 'h1') {
                $replacement = $doc->createElement('h2');
                while ($child->firstChild !== null) {
                    $replacement->appendChild($child->firstChild);
                }
                $parent->replaceChild($replacement, $child);
                $this->sanitizeChildren($replacement, $doc);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap disallowed wrapper tags (e.g. div/span/font) while recursively sanitizing children.
                $this->sanitizeChildren($child, $doc);
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
            $this->sanitizeChildren($child, $doc);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $kept = [];

        if ($tag === 'a') {
            $href = trim($element->getAttribute('href'));
            if ($this->isSafeHref($href)) {
                $kept['href'] = $href;
                if (preg_match('/^https?:\/\//i', $href) === 1) {
                    $kept['target'] = '_blank';
                    $kept['rel'] = 'noopener noreferrer';
                }
            }
        } elseif ($tag === 'img') {
            $src = trim($element->getAttribute('src'));
            if ($this->isSafeImageSrc($src)) {
                $kept['src'] = $src;
                $kept['alt'] = trim($element->getAttribute('alt'));
                $kept['loading'] = 'lazy';
                $kept['decoding'] = 'async';

                foreach (['width', 'height'] as $dim) {
                    $val = trim($element->getAttribute($dim));
                    if (ctype_digit($val) && (int) $val > 0 && (int) $val <= 4096) {
                        $kept[$dim] = $val;
                    }
                }
            }
        }

        // Remove all existing attributes first so zero on*, style, class, or data-* survive.
        while ($element->attributes->length > 0) {
            $attr = $element->attributes->item(0);
            if ($attr !== null) {
                $element->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'img' && ! isset($kept['src'])) {
            $element->parentNode?->removeChild($element);

            return;
        }

        foreach ($kept as $name => $value) {
            $element->setAttribute($name, $value);
        }
    }

    private function isSafeHref(string $href): bool
    {
        if ($href === '') {
            return false;
        }

        // Reject control chars or obfuscated schemes.
        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $href) ?? '';
        if ($normalized === '') {
            return false;
        }

        if (str_starts_with($normalized, '/') && ! str_starts_with($normalized, '//')) {
            return true;
        }

        if (str_starts_with($normalized, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($normalized, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }

    private function isSafeImageSrc(string $src): bool
    {
        if ($src === '') {
            return false;
        }

        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $src) ?? '';
        if (str_starts_with($normalized, '/storage/') || str_starts_with($normalized, '/images/')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($normalized, PHP_URL_SCHEME));

        return $scheme === 'https';
    }

    private function innerHtml(DOMElement $element, DOMDocument $doc): string
    {
        $html = '';
        foreach ($element->childNodes as $child) {
            $html .= (string) $doc->saveHTML($child);
        }

        return trim($html);
    }
}
