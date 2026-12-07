<?php

namespace App\Services;

use App\Models\Destination;
use App\Models\Experience;
use App\Models\Itinerary;
use DOMDocument;
use DOMElement;
use DOMText;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Post-processes CKEditor HTML before it is shown:
 *  - gives every h2/h3 an id and builds a table of contents
 *  - lazy-loads images and adds missing alt text
 *  - links the first mention of known destinations, experiences and journeys
 *    (capped per post, never inside existing links or headings)
 *  - rewrites absolute links to the old domain into site-relative links
 */
class ContentEnhancer
{
    public array $toc = [];

    public function enhance(?string $html, bool $autoLink = true, ?string $currentUrl = null, string $fallbackAlt = ''): string
    {
        $this->toc = [];
        if (! trim((string) $html)) {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="ic-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);

        // Headings → ids + TOC
        $used = [];
        foreach ($xp->query('//h2|//h3') as $h) {
            /** @var DOMElement $h */
            $text = trim($h->textContent);
            if ($text === '') {
                continue;
            }
            $id = $h->getAttribute('id') ?: Str::slug(Str::limit($text, 60, ''));
            $base = $id;
            $n = 2;
            while (isset($used[$id])) {
                $id = $base.'-'.$n++;
            }
            $used[$id] = true;
            $h->setAttribute('id', $id);
            $this->toc[] = ['id' => $id, 'text' => $text, 'level' => (int) substr($h->nodeName, 1)];
        }

        // Images
        foreach ($xp->query('//img') as $img) {
            /** @var DOMElement $img */
            $img->setAttribute('loading', 'lazy');
            $img->setAttribute('decoding', 'async');
            if (! $img->getAttribute('alt')) {
                $img->setAttribute('alt', $fallbackAlt);
            }
        }

        // Legacy absolute links → relative
        $legacyHost = parse_url(config('indiachalk.legacy_wp_url'), PHP_URL_HOST);
        foreach ($xp->query('//a[@href]') as $a) {
            /** @var DOMElement $a */
            $href = $a->getAttribute('href');
            $host = parse_url($href, PHP_URL_HOST);
            if ($legacyHost && $host && Str::endsWith($host, $legacyHost) && ! str_contains($href, '/wp-content/')) {
                $path = '/'.trim((string) parse_url($href, PHP_URL_PATH), '/');
                $a->setAttribute('href', $path === '/' ? '/' : $path);
            } elseif ($host && $host !== request()->getHost()) {
                $a->setAttribute('rel', 'noopener');
                $a->setAttribute('target', '_blank');
            }
        }

        if ($autoLink && config('indiachalk.auto_links.enabled')) {
            $this->autoLink($doc, $xp, $currentUrl);
        }

        $root = $doc->getElementById('ic-root');
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    /** name => url for every linkable entity, longest names first. */
    private function linkTargets(): array
    {
        return Cache::remember('content.link-targets', 600, function () {
            $targets = [];
            foreach (Destination::get(['name', 'slug']) as $d) {
                $targets[$d->name] = route('destinations.show', $d->slug);
            }
            foreach (Itinerary::published()->get(['title', 'slug']) as $i) {
                $targets[$i->title] = route('journeys.show', $i->slug);
            }
            foreach (Experience::published()->get(['title', 'slug']) as $e) {
                $targets[$e->title] = route('experiences.show', $e->slug);
            }
            uksort($targets, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

            return $targets;
        });
    }

    private function autoLink(DOMDocument $doc, DOMXPath $xp, ?string $currentUrl): void
    {
        $max = (int) config('indiachalk.auto_links.max_per_post', 6);
        $existing = [];
        foreach ($xp->query('//a[@href]') as $a) {
            $existing[rtrim($a->getAttribute('href'), '/')] = true;
        }

        $made = 0;
        foreach ($this->linkTargets() as $name => $url) {
            if ($made >= $max) {
                break;
            }
            $path = rtrim(parse_url($url, PHP_URL_PATH), '/');
            if (isset($existing[$url]) || isset($existing[$path]) || ($currentUrl && rtrim($currentUrl, '/') === rtrim($url, '/'))) {
                continue;
            }
            $pattern = '/\b('.preg_quote($name, '/').')\b/u';
            // Only text in paragraphs and list items, never inside links or headings.
            foreach ($xp->query('//p//text()[not(ancestor::a)] | //li//text()[not(ancestor::a)]') as $node) {
                /** @var DOMText $node */
                if (! preg_match($pattern, $node->nodeValue, $m, PREG_OFFSET_CAPTURE)) {
                    continue;
                }
                $offset = mb_strlen(substr($node->nodeValue, 0, $m[1][1]));
                $match = $node->splitText($offset);
                $match->splitText(mb_strlen($m[1][0]));
                $a = $doc->createElement('a');
                $a->setAttribute('href', $path ?: '/');
                $a->setAttribute('class', 'auto-link');
                $a->appendChild($doc->createTextNode($m[1][0]));
                $match->parentNode->replaceChild($a, $match);
                $existing[$path] = true;
                $made++;
                break;
            }
        }
    }
}
