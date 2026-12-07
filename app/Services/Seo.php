<?php

namespace App\Services;

/**
 * Collects page meta and JSON-LD for the current request.
 * Controllers call Seo::for(...) and the layout renders it.
 */
class Seo
{
    public string $title = '';
    public string $description = '';
    public ?string $image = null;
    public ?string $canonical = null;
    public bool $noindex = false;
    public string $type = 'website';
    public array $schemas = [];
    public array $breadcrumbs = [];

    public function set(string $title, ?string $description = null, ?string $image = null, ?string $canonical = null, bool $noindex = false): static
    {
        $this->title = $title;
        $this->description = $description ?: setting('seo_default_description', '');
        $this->image = $image;
        $this->canonical = $canonical;
        $this->noindex = $noindex;

        return $this;
    }

    public function forModel($model, ?string $canonical = null): static
    {
        return $this->set(
            $model->seoTitle(),
            $model->seoDescription(),
            $model->seoImage(),
            $model->canonical_url ?: $canonical,
            (bool) ($model->noindex ?? false),
        );
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function schema(array $schema): static
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /** @param array<string,string|null> $crumbs label => url (null for current page) */
    public function breadcrumbs(array $crumbs): static
    {
        $this->breadcrumbs = $crumbs;
        $items = [];
        $i = 1;
        foreach ($crumbs as $label => $url) {
            $items[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $label, 'item' => $url ?? url()->current()];
        }

        return $this->schema(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items]);
    }

    public function fullTitle(): string
    {
        $brand = setting('site_name', 'India Chalk');
        if (! $this->title) {
            return setting('seo_home_title', $brand.' | Experiential luxury travel in India');
        }

        if (str_contains($this->title, $brand)) {
            return $this->title;
        }
        // Keep titles within what Google shows (about 60–65 characters): drop the brand before truncating the topic.
        $full = $this->title.' | '.$brand;

        return mb_strlen($full) <= 65 ? $full : $this->title;
    }

    /** Organisation schema shown on every page: a travel agency with both offices. */
    public static function organisation(): array
    {
        $address = function (string $prefix, string $city) {
            $raw = trim((string) setting($prefix.'_address', ''));
            if ($raw === '') {
                return null;
            }
            preg_match('/\b(\d{6})\b/', $raw, $pin);
            $street = trim(preg_replace(['/\s*\n\s*/', '/,?\s*'.preg_quote($city, '/').'\s*\d{6}\s*$/i'], [', ', ''], $raw), ', ');

            return array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $street,
                'addressLocality' => $city,
                'postalCode' => $pin[1] ?? null,
                'addressRegion' => $city === 'Mumbai' ? 'Maharashtra' : 'Rajasthan',
                'addressCountry' => 'IN',
            ]);
        };

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            '@id' => url('/').'#organization',
            'name' => setting('site_name', 'India Chalk'),
            'legalName' => setting('legal_name', 'Kamaai India Chalk Pvt. Ltd.'),
            'url' => url('/'),
            'logo' => asset('images/brand/icon-512.png'),
            'image' => asset('images/brand/logo-black.png'),
            'description' => setting('seo_default_description', ''),
            'email' => setting('email', 'contact@indiachalk.com'),
            'telephone' => setting('phone', '+91 981 923 9871'),
            'areaServed' => 'India',
            'address' => array_values(array_filter([$address('mumbai', 'Mumbai'), $address('jaipur', 'Jaipur')])),
            'award' => self::affiliations('award')->pluck('name')->values()->all() ?: null,
            'memberOf' => self::affiliations('membership')->map(fn ($a) => array_filter(['@type' => 'Organization', 'name' => $a->name, 'url' => $a->url]))->values()->all() ?: null,
            'sameAs' => array_values(array_filter([
                setting('instagram_url'), setting('facebook_url'), setting('linkedin_url'), setting('youtube_url'), setting('pinterest_url'),
            ])),
        ], fn ($v) => $v !== null);
    }

    private static function affiliations(string $type): \Illuminate\Support\Collection
    {
        try {
            return \Illuminate\Support\Facades\Cache::remember('footer.affiliations', 600, fn () => \App\Models\Affiliation::orderBy('sort')->get())->where('type', $type);
        } catch (\Throwable) {
            return collect();
        }
    }
}
