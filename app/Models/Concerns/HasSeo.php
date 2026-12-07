<?php

namespace App\Models\Concerns;

trait HasSeo
{
    /** Title for <title>: explicit SEO title, else a sensible default for the type. */
    public function seoTitle(): string
    {
        return $this->seo_title ?: ($this->defaultSeoTitle() ?? $this->title ?? $this->name ?? '');
    }

    protected function defaultSeoTitle(): ?string
    {
        return null;
    }

    /**
     * Meta description: explicit, else the best summary field. Short summaries are
     * topped up with a sentence specific to the content type so no page ships
     * with a thin or duplicated description.
     */
    public function seoDescription(): string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }
        $text = plain($this->summary ?? $this->excerpt ?? $this->intro ?? $this->tagline ?? $this->description ?? $this->body ?? '', 300);
        if (mb_strlen($text) < 90 && ($extra = $this->seoDescriptionSuffix())) {
            $text = trim(rtrim($text, '.').'. '.$extra, '. ').'.';
        }

        return plain($text, 158);
    }

    protected function seoDescriptionSuffix(): ?string
    {
        return null;
    }

    public function seoImage(): ?string
    {
        $img = $this->og_image ?: ($this->hero_image ?? $this->featured_image ?? $this->image ?? null);

        return $img ? img($img) : null;
    }
}
