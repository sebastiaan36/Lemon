<?php

namespace App\Models;

use App\Enums\LogoColor;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'client_logos_color',
    'hero_title',
    'hero_body_text',
    'hero_bg_image',
    'hero_floating_images',
    'services_intro_text',
    'intro_statement',
    'services',
    'services_video',
    'team_avatars',
    'cases',
    'testimonial_quote',
    'testimonial_author',
    'testimonial_author_avatar',
    'testimonial_logo',
    'client_logos',
    'team_description',
    'team_button_text',
    'team_button_href',
    'team_photos',
    'seo_title',
    'meta_description',
    'seo_image',
])]
class HomepageContent extends Model
{
    use LogsActivity;

    /**
     * De "Meet the team"-pill toont de teamfoto's; ververs die bij opslaan.
     */
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(FloatingPill::CACHE_KEY));
    }

    /**
     * Matches the column default, so a model that was just created has it too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'client_logos_color' => 'yellow',
    ];

    protected function casts(): array
    {
        return [
            'client_logos_color' => LogoColor::class,
            'services' => 'array',
            'cases' => 'array',
            'hero_floating_images' => 'array',
            'team_avatars' => 'array',
            'client_logos' => 'array',
            'team_photos' => 'array',
        ];
    }

    /**
     * Haal de enige homepage-content-rij op, of maak een nieuwe aan.
     */
    public static function getSingleton(): self
    {
        return self::firstOrCreate([], [
            'hero_title' => 'Credible Creativity',
            'hero_body_text' => "People love brands that live up to what they say and do.\nNow more than ever.\nWe help your brand uncover its true essence and turn it into a credible, compelling story.\nOne that creates consistently engaging experiences, wows minds, and wins hearts.\nFrom A to Z.\nFrom customers to employees.\nThat is how you deliver on your brand promise.\nIt's what we love to do.\nThat's what we call ...",
            'intro_statement' => 'Credible Creativity',
            'services_intro_text' => 'Credible Creativity delivers on your brand promise through three connected services that engage everyone from customer to employee.',
            'services' => [
                [
                    'name' => 'Brand',
                    'description' => 'Tell your credible brand story, stand out in your market, and connect with your customers.',
                    'tags' => ['Positioning', 'Narrative', 'Campaigns', 'Visual identity', 'Activations', 'Social'],
                    'media' => null,
                ],
                [
                    'name' => 'Experience',
                    'description' => 'Create memorable, connected brand experiences that drive engagement and loyalty from A to Z, customer to employee.',
                    'tags' => ['Customer Journey', 'Digital', 'Events', 'Environments'],
                    'media' => null,
                ],
                [
                    'name' => 'Employee',
                    'description' => 'Activate your people as brand ambassadors and create a culture that lives your brand from the inside out.',
                    'tags' => ['Internal Comms', 'Culture', 'Engagement', 'Training'],
                    'media' => null,
                ],
            ],
            'cases' => [],
            'team_button_text' => 'About us',
            'team_button_href' => '#about',
        ]);
    }
}
