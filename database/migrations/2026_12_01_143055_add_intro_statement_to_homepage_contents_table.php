<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_HERO_BODY = "People love brands that live up to what they say and do. Now more than ever. We help your brand uncover its true essence and turn it into a credible, compelling story. One that creates consistently engaging experiences, wows minds, and wins hearts. From A to Z. From customers to employees. That is how you deliver on your brand promise. It's what we love to do, and what we call Credible Creativity.";

    private const MANIFESTO = "People love brands that live up to what they say and do.\nNow more than ever.\nWe help your brand uncover its true essence and turn it into a credible, compelling story.\nOne that creates consistently engaging experiences, wows minds, and wins hearts.\nFrom A to Z.\nFrom customers to employees.\nThat is how you deliver on your brand promise.\nIt's what we love to do.\nThat's what we call ...";

    /**
     * Feedback 01-12: de hero-tekst wordt een manifest (regel voor regel) dat
     * eindigt op "That's what we call ...", en het gele blok toont groot
     * "Credible Creativity". Overschrijft geen tekst die in het CMS is aangepast.
     */
    public function up(): void
    {
        Schema::table('homepage_contents', function (Blueprint $table): void {
            $table->string('intro_statement')->nullable()->after('services_intro_text');
        });

        DB::table('homepage_contents')->update(['intro_statement' => 'Credible Creativity']);

        DB::table('homepage_contents')
            ->where('hero_body_text', self::OLD_HERO_BODY)
            ->update(['hero_body_text' => self::MANIFESTO]);
    }

    public function down(): void
    {
        DB::table('homepage_contents')
            ->where('hero_body_text', self::MANIFESTO)
            ->update(['hero_body_text' => self::OLD_HERO_BODY]);

        Schema::table('homepage_contents', function (Blueprint $table): void {
            $table->dropColumn('intro_statement');
        });
    }
};
