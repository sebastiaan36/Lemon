<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Logo colour per logo block. Defaults keep how each block looks today.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private array $columns = [
        'industries' => ['proof_logos_color', 'yellow'],
        'homepage_contents' => ['client_logos_color', 'yellow'],
        'contact_page_contents' => ['client_logos_color', 'original'],
        'cxbyex_page_contents' => ['brand_logos_color', 'yellow'],
        'case_studies' => ['intro_logo_color', 'original'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->columns as $table => [$column, $default]) {
            Schema::table($table, function (Blueprint $table) use ($column, $default) {
                $table->string($column, 20)->default($default);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->columns as $table => [$column]) {
            Schema::table($table, function (Blueprint $table) use ($column) {
                $table->dropColumn($column);
            });
        }
    }
};
