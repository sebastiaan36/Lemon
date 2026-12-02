<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_BODY = "We love a great story. It's been the recipe for human engagement since the beginning of time. Stories engage, simplify and spread. We use that power for your brand.";

    private const NEW_BODY = "It's been the recipe for human engagement since the beginning of time. Stories engage, simplify and spread. We use that power for your brand.";

    /**
     * Feedback About 01-12: "We're keeping ancient actual" wordt "We love a great
     * story" (de openingszin van de tekst schuift naar de titel) en de titel
     * boven Our Brand Narrative Approach vervalt. Alleen ongewijzigde teksten.
     */
    public function up(): void
    {
        DB::table('about_page_contents')
            ->where('ancient_title_line1', "We're keeping")
            ->where('ancient_title_line2', 'ancient actual')
            ->update(['ancient_title_line1' => 'We love', 'ancient_title_line2' => 'a great story']);

        DB::table('about_page_contents')
            ->where('ancient_body', self::OLD_BODY)
            ->update(['ancient_body' => self::NEW_BODY]);

        DB::table('about_page_contents')
            ->where('approach_title', 'Our Brand Narrative Approach™')
            ->update(['approach_title' => null]);
    }

    public function down(): void
    {
        DB::table('about_page_contents')
            ->where('ancient_title_line1', 'We love')
            ->where('ancient_title_line2', 'a great story')
            ->update(['ancient_title_line1' => "We're keeping", 'ancient_title_line2' => 'ancient actual']);

        DB::table('about_page_contents')
            ->where('ancient_body', self::NEW_BODY)
            ->update(['ancient_body' => self::OLD_BODY]);

        DB::table('about_page_contents')
            ->whereNull('approach_title')
            ->update(['approach_title' => 'Our Brand Narrative Approach™']);
    }
};
