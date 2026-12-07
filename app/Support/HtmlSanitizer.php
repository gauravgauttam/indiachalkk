<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list cleaner for rich text saved from CKEditor (and imported WordPress posts).
 * Editors are trusted staff, but a stolen editor login or a pasted snippet must not be
 * able to plant scripts on public pages (stored XSS). Keeps everything CKEditor makes:
 * headings, lists, links, images, figures, tables, quotes, embeds from YouTube/Vimeo.
 */
class HtmlSanitizer
{
    private const TAGS = [
        'p', 'br', 'hr', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'small', 'mark', 'code', 'pre',
        'blockquote', 'ul', 'ol', 'li', 'a', 'img', 'figure', 'figcaption', 'picture', 'source', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'caption', 'colgroup', 'col', 'span', 'div', 'iframe', 'oembed', 'dl', 'dt', 'dd', 'abbr', 'cite', 'q', 'time',
    ];

    private const ATTRS = [
        '*' => ['class', 'id', 'title', 'lang', 'dir'],
        'a' => ['href', 'target', 'rel', 'name'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'srcset', 'sizes'],
        'source' => ['srcset', 'type', 'media', 'sizes'],
        'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'loading'],
        'oembed' => ['url'],
        'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan', 'scope'],
        'col' => ['span'], 'ol' => ['start', 'reversed', 'type'], 'li' => ['value'],
        'time' => ['datetime'], 'abbr' => ['title'], 'figure' => ['class'],
        'span' => ['style'], 'p' => ['style'],
    ];

    /** Iframes only from video hosts. */
    private const FRAME_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'www.google.com'];

    /** Elements removed with their contents. */
    private const DROP = ['script', 'style', 'object', 'embed', 'applet', 'form', 'input', 'button', 'select', 'textarea', 'meta', 'link', 'base', 'svg', 'math', 'template', 'noscript', 'frame', 'frameset'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        if (! $root) {
            return e(strip_tags($html));
        }
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }
            if (! in_array($tag, self::TAGS, true)) {
                // Unknown wrapper (e.g. <font>, <center>): keep its text and children, lose the tag.
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }
            self::cleanAttributes($child, $tag);
            if ($tag === 'iframe' && ! self::allowedFrame($child->getAttribute('src'))) {
                $node->removeChild($child);

                continue;
            }
            self::walk($child);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::ATTRS['*'], self::ATTRS[$tag] ?? []);
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->name);

                continue;
            }
            $value = trim($attr->value);
            if (in_array($name, ['href', 'src', 'url'], true) && ! self::safeUrl($value)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'srcset' && preg_match('/(?:javascript|data|vbscript):/i', $value)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'style') {
                // CKEditor only writes text alignment and colour; keep those, drop anything else.
                $keep = collect(explode(';', $value))->map('trim')->filter(fn ($d) => preg_match('/^(text-align|color|background-color)\s*:\s*[#a-z0-9(),.%\s-]+$/i', $d) && ! preg_match('/url\(|expression/i', $d));
                $keep->isEmpty() ? $el->removeAttribute('style') : $el->setAttribute('style', $keep->implode('; '));
            }
        }
        // Links opening a new tab must not hand the opener to the other site.
        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $rel = array_unique(array_filter(array_merge(explode(' ', $el->getAttribute('rel')), ['noopener', 'noreferrer'])));
            $el->setAttribute('rel', implode(' ', $rel));
        }
    }

    private static function safeUrl(string $url): bool
    {
        $decoded = html_entity_decode(preg_replace('/[\x00-\x20]+/', '', $url), ENT_QUOTES | ENT_HTML5);
        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $decoded, $m)) {
            return in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true);
        }

        return true; // relative URLs, #anchors
    }

    private static function allowedFrame(string $src): bool
    {
        $host = strtolower((string) parse_url($src, PHP_URL_HOST));

        return str_starts_with($src, 'https://') && in_array($host, self::FRAME_HOSTS, true);
    }
}
