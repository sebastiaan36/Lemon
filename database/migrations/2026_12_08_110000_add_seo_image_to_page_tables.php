<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = [
        'homepage_contents',
        'about_page_contents',
        'contact_page_contents',
        'cxbyex_page_contents',
        'jobs_page_contents',
        'industries_page_contents',
        'case_studies',
        'blogs',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('seo_image')->nullable()->after('meta_description');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('seo_image');
            });
        }
    }
};
