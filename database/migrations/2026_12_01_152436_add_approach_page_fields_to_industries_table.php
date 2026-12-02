<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Feedback 01-12: de approach staat niet meer op de Industries-pagina maar op
     * een eigen korte pagina, gelinkt met een knop.
     */
    public function up(): void
    {
        Schema::table('industries', function (Blueprint $table): void {
            $table->text('approach_intro')->nullable()->after('approach_title');
            $table->string('approach_button_text')->nullable()->after('approach_intro');
        });

        DB::table('industries')
            ->where('slug', 'aviation')
            ->whereNull('approach_intro')
            ->update([
                'approach_intro' => 'We navigate three interconnected areas that drive each other forward.',
                'approach_button_text' => 'Discover our approach',
            ]);
    }

    public function down(): void
    {
        Schema::table('industries', function (Blueprint $table): void {
            $table->dropColumn(['approach_intro', 'approach_button_text']);
        });
    }
};
