<?php

namespace App\Models;

use App\Enums\CaseStatus;
use App\Enums\LogoColor;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Database\Factories\IndustryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'proof_logos_color',
    'name',
    'slug',
    'status',
    'sort_order',
    'headline',
    'why_title',
    'why_lead',
    'why_body',
    'cases',
    'approach_title',
    'approach_intro',
    'approach_button_text',
    'approach_items',
    'belief_title',
    'belief_body',
    'belief_highlight',
    'cta_text',
    'cta_primary_text',
    'cta_primary_href',
    'cta_secondary_text',
    'cta_secondary_href',
    'proof_title',
    'proof_logos',
    'impact_title',
    'impact_body',
    'impact_case_id',
    'impact_media',
    'impact_stats',
    'insights_title',
    'insights_blogs',
])]
class Industry extends Model
{
    /** @use HasFactory<IndustryFactory> */
    use HasFactory;

    use HasUniqueSlug;
    use LogsActivity;

    public const MENU_CACHE_KEY = 'site-header.industries';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::MENU_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::MENU_CACHE_KEY));
    }

    /**
     * Matches the column default, so a model that was just created has it too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'proof_logos_color' => 'yellow',
    ];

    protected function casts(): array
    {
        return [
            'proof_logos_color' => LogoColor::class,
            'status' => CaseStatus::class,
            'sort_order' => 'integer',
            'cases' => 'array',
            'approach_items' => 'array',
            'proof_logos' => 'array',
            'impact_stats' => 'array',
            'insights_blogs' => 'array',
        ];
    }

    /**
     * @return BelongsTo<CaseStudy, $this>
     */
    public function impactCase(): BelongsTo
    {
        return $this->belongsTo(CaseStudy::class, 'impact_case_id');
    }

    protected function slugSource(): string
    {
        return 'name';
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', CaseStatus::Published);
    }
}
