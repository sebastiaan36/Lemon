<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Feedback 04-12: Lifestyle shows 4 client logos like the other industries.
     * Tops it up with placeholder logos from Aviation that it doesn't have yet.
     */
    public function up(): void
    {
        $logos = fn (string $slug): array => json_decode((string) DB::table('industries')->where('slug', $slug)->value('proof_logos'), true) ?: [];

        $lifestyle = $logos('lifestyle');

        if ($lifestyle === [] || count($lifestyle) >= 4) {
            return;
        }

        $present = array_column($lifestyle, 'logo');
        $extra = array_filter($logos('aviation'), fn (array $item): bool => ! in_array($item['logo'] ?? null, $present, true));

        DB::table('industries')->where('slug', 'lifestyle')->update([
            'proof_logos' => json_encode(array_slice([...$lifestyle, ...$extra], 0, 4)),
        ]);
    }

    public function down(): void
    {
        // Content change; nothing to roll back.
    }
};
