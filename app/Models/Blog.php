<?php

namespace App\Models;

use App\Enums\BlogType;
use App\Enums\CaseStatus;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'slug',
    'type',
    'external_url',
    'source',
    'category',
    'tags',
    'author_name',
    'author_photo',
    'header_photo',
    'intro',
    'content',
    'status',
    'published_at',
    'seo_title',
    'meta_description',
    'seo_image',
])]
class Blog extends Model
{
    use HasUniqueSlug;
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'status' => CaseStatus::class,
            'type' => BlogType::class,
            'published_at' => 'datetime',
            'tags' => 'array',
        ];
    }

    /**
     * Een insight met externe link heeft geen eigen pagina: de kaart linkt direct door.
     */
    public function isExternal(): bool
    {
        return filled($this->external_url);
    }

    /**
     * Waar de kaart naartoe linkt: de externe bron of de eigen blogpagina.
     */
    public function cardUrl(): string
    {
        return $this->isExternal() ? (string) $this->external_url : '/blog/'.$this->slug;
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', CaseStatus::Published)
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }
}
