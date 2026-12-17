<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cases_page_contents', function (Blueprint $table) {
            $table->id();
            $table->text('editorial_text')->nullable();
            $table->string('primary_button_text')->nullable();
            $table->string('primary_button_url')->nullable();
            $table->string('contact_button_text')->nullable();
            $table->string('contact_button_url')->nullable();
            $table->string('contact_avatar')->nullable();
            $table->timestamps();
        });

        // The yellow block was hard-coded until now; start from its copy, with
        // Gijs's photo from the contact page instead of the old avatar.
        DB::table('cases_page_contents')->insert([
            'editorial_text' => "We love a great story. It's been the recipe for human engagement since the beginning of time. Stories engage, simplify and spread. We use that power for your brand.",
            'primary_button_text' => 'Credible Creativity',
            'primary_button_url' => '/',
            'contact_button_text' => 'Get in touch',
            'contact_button_url' => '/contact',
            'contact_avatar' => $this->gijsPhoto(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cases_page_contents');
    }

    private function gijsPhoto(): ?string
    {
        if (! Schema::hasTable('contact_page_contents')) {
            return null;
        }

        $members = json_decode((string) DB::table('contact_page_contents')->value('team_members'), true);

        foreach (is_array($members) ? $members : [] as $member) {
            if (is_array($member) && str_starts_with(strtolower(trim((string) ($member['name'] ?? ''))), 'gijs') && filled($member['photo'] ?? null)) {
                return (string) $member['photo'];
            }
        }

        return null;
    }
};
