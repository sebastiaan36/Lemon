<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The fourth result from the checked copy doc, at the position the doc
     * gives it. Skipped when the case already has four results or the
     * stat is already there (an editor may have added it in the CMS).
     *
     * @var array<string, array{position: int, stat: array{prefix: ?string, value: string, suffix: ?string, label: string}}>
     */
    private const STATS = [
        'hcob-clarity-is-capital' => ['position' => 2, 'stat' => ['prefix' => null, 'value' => '20', 'suffix' => null, 'label' => 'Roles filled']],
        'visit-twente' => ['position' => 2, 'stat' => ['prefix' => null, 'value' => '300', 'suffix' => 'k', 'label' => 'Free publicity']],
    ];

    public function up(): void
    {
        foreach (self::STATS as $slug => ['position' => $position, 'stat' => $stat]) {
            $stats = json_decode((string) DB::table('case_studies')->where('slug', $slug)->value('results_stats'), true);

            if (! is_array($stats) || count($stats) >= 4 || in_array($stat['label'], array_column($stats, 'label'), true)) {
                continue;
            }

            array_splice($stats, min($position, count($stats)), 0, [$stat]);

            DB::table('case_studies')->where('slug', $slug)->update(['results_stats' => json_encode($stats)]);
        }
    }

    public function down(): void
    {
        foreach (self::STATS as $slug => ['stat' => $stat]) {
            $stats = json_decode((string) DB::table('case_studies')->where('slug', $slug)->value('results_stats'), true);

            if (! is_array($stats)) {
                continue;
            }

            $stats = array_values(array_filter($stats, fn (array $item): bool => ($item['label'] ?? null) !== $stat['label']));
            DB::table('case_studies')->where('slug', $slug)->update(['results_stats' => json_encode($stats)]);
        }
    }
};
