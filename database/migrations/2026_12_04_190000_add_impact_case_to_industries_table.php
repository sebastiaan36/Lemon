<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Feedback 04-12: every industry follows the Financial layout. The proof block
     * shows one case (image that links to the case, text, figures) instead of a
     * case carousel at the top.
     */
    public function up(): void
    {
        Schema::table('industries', function (Blueprint $table): void {
            $table->string('impact_case_id')->nullable()->after('impact_body');
            $table->string('impact_media')->nullable()->after('impact_case_id');
        });

        // Aviation already showed Delta in its carousel; the feedback names Delta as its case.
        $aviation = DB::table('industries')->where('slug', 'aviation')->first(['id', 'cases']);
        $caseId = collect(json_decode((string) ($aviation->cases ?? '[]'), true) ?: [])->first();

        if ($aviation && filled($caseId)) {
            DB::table('industries')->where('id', $aviation->id)->update(['impact_case_id' => (string) $caseId]);
        }
    }

    public function down(): void
    {
        Schema::table('industries', function (Blueprint $table): void {
            $table->dropColumn(['impact_case_id', 'impact_media']);
        });
    }
};
