<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback 28-12: de casebeelden op About en het Delta-blok op CXbyEX nemen hun
 * labels (services) automatisch over van een gekoppelde case; het CXbyEX-blok
 * linkt ook naar die case. Op Industries krijgt "Get in touch" de foto van Gijs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('about_page_contents', function (Blueprint $table) {
            $table->string('growth_case_id')->nullable()->after('growth_client_name');
            $table->string('narrative_case_id')->nullable()->after('narrative_client_name');
        });

        Schema::table('cxbyex_page_contents', function (Blueprint $table) {
            $table->string('case_id')->nullable()->after('case_client_name');
        });

        $caseId = fn (string $slug): ?string => ($id = DB::table('case_studies')->where('slug', $slug)->value('id')) !== null
            ? (string) $id
            : null;

        DB::table('about_page_contents')->update([
            'growth_case_id' => $caseId('sunny-cars'),
            'narrative_case_id' => $caseId('veloretti-an-amsterdam-bicycle-story'),
        ]);

        DB::table('cxbyex_page_contents')->update([
            'case_id' => $caseId('delta-air-lines'),
        ]);

        // Industries "Get in touch": de foto van Gijs i.p.v. een oud-medewerker.
        $gijs = DB::table('curator')->where('name', 'p04-03a-team-portret-gijs')->value('id');

        if ($gijs !== null) {
            DB::table('industries_page_contents')->whereNull('cta_avatar')->update(['cta_avatar' => (string) $gijs]);
        }
    }

    public function down(): void
    {
        Schema::table('about_page_contents', function (Blueprint $table) {
            $table->dropColumn(['growth_case_id', 'narrative_case_id']);
        });

        Schema::table('cxbyex_page_contents', function (Blueprint $table) {
            $table->dropColumn('case_id');
        });
    }
};
