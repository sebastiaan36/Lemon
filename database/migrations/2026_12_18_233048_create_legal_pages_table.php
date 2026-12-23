<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legal pages (privacy statement, terms and conditions), filled with the
     * texts from the copy doc so they exist on every environment after deploy.
     */
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('content')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
        });

        $pages = [
            [
                'slug' => 'privacy-statement',
                'title' => 'Privacy statement',
                'seo_title' => 'Privacy statement | Lemon Scented Tea',
                'meta_description' => 'How Lemon Scented Tea handles personal data from lemonscentedtea.com: what we collect, why, how long we keep it and what your rights are.',
            ],
            [
                'slug' => 'terms-and-conditions',
                'title' => 'General Terms and Conditions of Lemon Scented Tea B.V.',
                'seo_title' => 'Terms and conditions | Lemon Scented Tea',
                'meta_description' => 'The general terms and conditions of Lemon Scented Tea B.V. for all proposals, quotations and agreements with our clients.',
            ],
        ];

        foreach ($pages as $page) {
            DB::table('legal_pages')->insert([
                ...$page,
                'content' => file_get_contents(database_path("data/legal/{$page['slug']}.html")),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
