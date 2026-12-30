<?php

namespace App\Models;

use App\Enums\CaseStatus;
use App\Enums\LogoColor;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Database\Factories\CaseStudyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'intro_logo_color',
    'name',
    'slug',
    'client_name',
    'accent_color',
    'style_variant',
    'hero_title',
    'hero_title_line_1',
    'hero_title_line_2',
    'hero_title_line_3',
    'hero_subtitle',
    'hero_media',
    'hero_duration',
    'intro_logo',
    'touchpoints',
    'overview_title',
    'overview_body',
    'gallery_items',
    'highlight_title',
    'highlight_body',
    'highlight_media',
    'highlight_button_text',
    'campaign_title',
    'campaign_body',
    'campaign_media',
    'story_title',
    'story_body',
    'story_media',
    'pre_callout_title',
    'pre_callout_body',
    'pre_callout_gallery_items',
    'story_images',
    'callout_title',
    'secondary_story_body',
    'secondary_story_media',
    'secondary_story_button_text',
    'results_heading',
    'results_stats',
    'optional_panel_title',
    'optional_panel_body',
    'optional_panel_button_text',
    'block_settings',
    'is_featured',
    'show_in_menu',
    'sort_order',
    'status',
    'homepage_video_id',
    'homepage_photo_id',
    'autoplay_video',
    'seo_title',
    'meta_description',
    'seo_image',
])]
class CaseStudy extends Model
{
    public const PREVIEW_COLUMNS = ['id', 'name', 'slug', 'homepage_photo_id', 'homepage_video_id'];

    public const CARD_COLUMNS = [...self::PREVIEW_COLUMNS, 'client_name', 'touchpoints', 'autoplay_video'];

    /** @use HasFactory<CaseStudyFactory> */
    use HasFactory;

    use HasUniqueSlug;
    use LogsActivity;

    protected static function booted(): void
    {
        static::saving(function (self $caseStudy): void {
            $caseStudy->client_name ??= $caseStudy->name;
            $caseStudy->hero_title ??= $caseStudy->name;
            $caseStudy->hero_title_line_1 ??= $caseStudy->hero_title;
            $caseStudy->hero_subtitle ??= $caseStudy->client_name;
            $caseStudy->accent_color ??= '#0A7949';
            $caseStudy->results_heading ??= 'Results';
        });

        // Er is maar één menu-case: zet je hem bij een case aan, dan gaat hij bij de rest uit.
        static::saved(function (self $caseStudy): void {
            if ($caseStudy->show_in_menu && ($caseStudy->wasRecentlyCreated || $caseStudy->wasChanged('show_in_menu'))) {
                static::query()->whereKeyNot($caseStudy->getKey())->where('show_in_menu', true)->update(['show_in_menu' => false]);
            }

            Cache::forget('site-header.highlighted-cases');
        });
        static::deleted(fn () => Cache::forget('site-header.highlighted-cases'));
    }

    /**
     * Matches the column default, so a model that was just created has it too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'intro_logo_color' => 'original',
    ];

    protected function casts(): array
    {
        return [
            'intro_logo_color' => LogoColor::class,
            'style_variant' => 'integer',
            'is_featured' => 'boolean',
            'show_in_menu' => 'boolean',
            'autoplay_video' => 'boolean',
            'touchpoints' => 'array',
            'results_stats' => 'array',
            'gallery_items' => 'array',
            'pre_callout_gallery_items' => 'array',
            'story_images' => 'array',
            'block_settings' => 'array',
            'status' => CaseStatus::class,
        ];
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true)
            ->where('status', CaseStatus::Published)
            ->inOverviewOrder();
    }

    public function scopeInOverviewOrder(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', CaseStatus::Published);
    }

    public function isConcept(): bool
    {
        return $this->status === CaseStatus::Concept;
    }

    protected function slugSource(): string
    {
        return 'name';
    }

    protected function slugFallback(): string
    {
        return 'case';
    }
}
