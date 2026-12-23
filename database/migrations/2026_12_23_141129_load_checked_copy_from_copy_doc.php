<?php

use App\Support\CheckedCopy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * The checked copy (tab "Gecheckt - Copy" of the copy doc): pages,
     * case texts and the job listings, now in English.
     */
    public function up(): void
    {
        $data = json_decode((string) file_get_contents(database_path('data/copy-checked-2026-12-23.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ((new CheckedCopy)->apply($data) as $skipped) {
            Log::warning("Gecheckte copy niet ingeladen: {$skipped}");
        }
    }

    public function down(): void
    {
        //
    }
};
