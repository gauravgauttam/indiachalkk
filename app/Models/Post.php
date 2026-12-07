<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class Post extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = [
        'faqs' => 'array',
        'published_at' => 'datetime',
        'content_updated_at' => 'datetime',
        'is_featured' => 'boolean',
        'auto_link' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('posts.status', 'published')
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class);
    }

    public function experiences(): BelongsToMany
    {
        return $this->belongsToMany(Experience::class);
    }

    public function url(): string
    {
        return route('post.show', $this->slug);
    }

    public function authorName(): string
    {
        return $this->author?->name ?? $this->author_name ?? 'India Chalk';
    }

    public function takeawayList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\n/', (string) $this->key_takeaways))));
    }

    /**
     * Related reading: shares a destination first, then category, then most recent.
     * This is the backbone of internal linking between journal stories.
     */
    public function related(int $limit = 3): Collection
    {
        $destIds = $this->destinations->pluck('id');

        $related = Post::published()->whereKeyNot($this->id)
            ->when($destIds->isNotEmpty(), fn ($q) => $q->whereHas('destinations', fn ($d) => $d->whereIn('destinations.id', $destIds)))
            ->latest('published_at')->take($limit)->get();

        if ($related->count() < $limit && $this->blog_category_id) {
            $related = $related->concat(
                Post::published()->whereKeyNot($this->id)->whereNotIn('id', $related->pluck('id'))
                    ->where('blog_category_id', $this->blog_category_id)
                    ->latest('published_at')->take($limit - $related->count())->get()
            );
        }

        if ($related->count() < $limit) {
            $related = $related->concat(
                Post::published()->whereKeyNot($this->id)->whereNotIn('id', $related->pluck('id'))
                    ->latest('published_at')->take($limit - $related->count())->get()
            );
        }

        return $related;
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            $words = str_word_count(strip_tags((string) $post->body));
            $post->reading_minutes = max(1, (int) round($words / 220));
        });
    }
}
