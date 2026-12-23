<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Texts that are optional in the CMS forms but were NOT NULL in the
     * database: clearing one made saving the page fail with a SQL error.
     *
     * @var array<string, array<string, string>>
     */
    private const COLUMNS = [
        'about_page_contents' => [
            'intro_quote_line1' => 'And Lemon?',
            'intro_quote_line2' => 'We keep it fresh.',
            'cta_text' => 'Tell us about your project',
            'cta_href' => '/contact',
            'credible_title_line1' => 'Credible',
            'credible_title_line2' => 'Creativity',
            'growth_title_line1' => 'Total brand',
            'growth_title_line2' => 'growth',
            'ancient_title_line1' => "We're keeping",
            'ancient_title_line2' => 'ancient actual',
            'international_title_line1' => 'International',
            'international_title_line2' => 'community',
            'join_team_text' => 'Join our team',
            'join_team_href' => '/careers',
        ],
        'contact_page_contents' => [
            'client_logos_label' => 'These brands called us before',
            'join_intro_text' => 'We are always looking for new talent',
            'join_title_line1' => 'Join',
            'join_title_line2' => 'lemon',
            'join_button_text' => 'All jobs',
        ],
        'job_listings' => [
            'apply_button_text' => 'Want this job?',
        ],
    ];

    public function up(): void
    {
        $this->alter(nullable: true);
    }

    public function down(): void
    {
        $this->alter(nullable: false);
    }

    private function alter(bool $nullable): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $nullable): void {
                foreach ($columns as $column => $default) {
                    $blueprint->string($column)->default($default)->nullable($nullable)->change();
                }
            });
        }
    }
};
