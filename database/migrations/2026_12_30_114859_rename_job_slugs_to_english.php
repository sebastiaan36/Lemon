<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dutch job slugs (visible as /jobs#slug) and their English replacement.
     * The old links keep working through LEGACY_SLUGS in Jobs.vue.
     *
     * @var array<string, string>
     */
    private const SLUGS = [
        'strateeg' => 'strategist',
        'creatief-team' => 'creative-team',
        'account-stagaire' => 'account-intern',
        'social-new-business-events-stagiaire' => 'social-new-business-events-intern',
    ];

    public function up(): void
    {
        $this->rename(self::SLUGS);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::SLUGS));
    }

    /**
     * @param  array<string, string>  $slugs
     */
    private function rename(array $slugs): void
    {
        foreach ($slugs as $from => $to) {
            if (DB::table('job_listings')->where('slug', $to)->exists()) {
                continue;
            }

            DB::table('job_listings')->where('slug', $from)->update(['slug' => $to]);
        }
    }
};
