<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasRevisions;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use Auditable, HasRevisions, HasSeo, HasTranslations, Publishable, SoftDeletes;

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'cover_media_id', 'gallery_id', 'author_id', 'status', 'published_at', 'is_featured', 'custom_fields', 'translation_status', 'version', 'comments_open'];

    protected array $translatable = ['title', 'slug', 'excerpt', 'body'];

    protected array $revisionable = ['title', 'slug', 'excerpt', 'body', 'cover_media_id', 'gallery_id', 'author_id', 'status', 'published_at', 'is_featured', 'custom_fields', 'translation_status'];

    protected array $auditExclude = ['body', 'views'];

    protected $casts = ['published_at' => 'datetime', 'is_featured' => 'boolean', 'comments_open' => 'boolean', 'custom_fields' => 'array', 'translation_status' => 'array'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /** Encyclopedia artists this article is about (2.7.0). */
    public function linkedArtists(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class, 'article_entities', 'article_id', 'entity_id')->wherePivot('entity_type', 'artist')->orderBy('name');
    }

    /** Encyclopedia albums this article is about (2.7.0). */
    public function linkedAlbums(): BelongsToMany
    {
        return $this->belongsToMany(Album::class, 'article_entities', 'article_id', 'entity_id')->wherePivot('entity_type', 'album')->orderBy('title');
    }

    public function videos(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(VideoEmbed::class, 'owner')->where('status', 'verified');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('article', ['slug' => $this->t('slug', $locale)], $locale);
    }

    public function revisionRelations(): array
    {
        return ['categories' => $this->categories()->pluck('categories.id')->all(), 'tags' => $this->tags()->pluck('tags.id')->all()];
    }

    public function restoreRevisionRelations(array $rel): void
    {
        $this->categories()->sync(array_filter($rel['categories'] ?? [], fn ($id) => Category::whereKey($id)->exists()));
        $this->tags()->sync(array_filter($rel['tags'] ?? [], fn ($id) => Tag::whereKey($id)->exists()));
    }

    public function readingMinutes(?string $locale = null): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->t('body', $locale))) / 200));
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
