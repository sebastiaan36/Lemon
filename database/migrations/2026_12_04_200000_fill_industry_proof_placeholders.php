<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Feedback 04-12: every industry gets the same proof block ("Proof that counts",
     * figures, client logos). Industries without figures or logos get placeholders
     * (copied from an industry that has them) that the client replaces in the CMS.
     */
    public function up(): void
    {
        $industries = DB::table('industries')->orderBy('sort_order')->orderBy('id')->get(['id', 'proof_logos', 'impact_stats']);

        $filled = fn (?string $json): bool => ! empty(json_decode((string) $json, true));

        $logos = $industries->first(fn ($industry): bool => $filled($industry->proof_logos))?->proof_logos;
        $stats = $industries->first(fn ($industry): bool => $filled($industry->impact_stats))?->impact_stats;

        foreach ($industries as $industry) {
            $changes = ['proof_title' => 'Proof that counts'];

            if ($logos !== null && ! $filled($industry->proof_logos)) {
                $changes['proof_logos'] = $logos;
            }

            if ($stats !== null && ! $filled($industry->impact_stats)) {
                $changes['impact_stats'] = $stats;
            }

            DB::table('industries')->where('id', $industry->id)->update($changes);
        }
    }

    public function down(): void
    {
        // Content change; nothing to roll back.
    }
};
