<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Loads reviewed copy from the copy doc (a JSON file in database/data) into
 * the CMS: page fields, case texts and job listings. Every change targets one
 * field. A "find" that is no longer in the field is skipped and reported, so
 * a text an editor rewrote in the CMS is not overwritten by accident.
 */
class CheckedCopy
{
    /** @var list<string> */
    private array $skipped = [];

    /**
     * @param  array{pages?: list<array<string, mixed>>, cases?: array<string, array<string, mixed>>, jobs?: list<array<string, mixed>>}  $data
     * @return list<string> the changes that could not be applied
     */
    public function apply(array $data): array
    {
        foreach ($data['pages'] ?? [] as $operation) {
            $this->applyPageOperation($operation);
        }

        foreach ($data['cases'] ?? [] as $id => $case) {
            $this->applyCase((string) $id, $case);
        }

        foreach ($data['jobs'] ?? [] as $job) {
            $this->applyJob($job);
        }

        return $this->skipped;
    }

    /**
     * @param  array{table: string, column: string, where?: array<string, string>, path?: string, set?: string, find?: string, replace?: string}  $operation
     */
    private function applyPageOperation(array $operation): void
    {
        $query = DB::table($operation['table'])->where($operation['where'] ?? []);
        $row = $query->first(['id', $operation['column']]);
        $label = $operation['table'].'.'.$operation['column'].(isset($operation['path']) ? '.'.$operation['path'] : '');

        if ($row === null) {
            $this->skipped[] = "{$label}: rij niet gevonden";

            return;
        }

        $value = $row->{$operation['column']};

        if (isset($operation['path'])) {
            $decoded = json_decode((string) $value, true);

            if (! is_array($decoded) || ! Arr::has($decoded, $operation['path'])) {
                $this->skipped[] = "{$label}: pad niet gevonden";

                return;
            }

            $updated = $this->change((string) Arr::get($decoded, $operation['path']), $operation, $label);

            if ($updated === null) {
                return;
            }

            Arr::set($decoded, $operation['path'], $updated);
            $value = json_encode($decoded);
        } else {
            $value = $this->change((string) $value, $operation, $label);

            if ($value === null) {
                return;
            }
        }

        DB::table($operation['table'])->where('id', $row->id)->update([$operation['column'] => $value]);
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function applyCase(string $id, array $case): void
    {
        $row = DB::table('case_studies')->where('slug', $case['slug'])->first();

        if ($row === null) {
            $this->skipped[] = "{$id}: case {$case['slug']} niet gevonden";

            return;
        }

        $values = [];

        $sections = [
            'overview' => ['overview'],
            'aanpak' => ['highlight', 'campaign'],
            'campagne' => ['story', 'highlight', 'campaign'],
            'verhaal' => ['pre_callout', 'story'],
        ];

        foreach ($sections as $section => $blocks) {
            if (! isset($case[$section])) {
                continue;
            }

            $block = $this->blockFor($row, $case['old_titles'][$section] ?? null, $blocks, $section === 'aanpak');
            $values["{$block}_title"] = $case[$section]['title'];
            $values["{$block}_body"] = $case[$section]['body'];
        }

        if (isset($case['results_heading'])) {
            $values['results_heading'] = $case['results_heading'];
        }

        DB::table('case_studies')->where('id', $row->id)->update([...$values, 'updated_at' => now()]);
    }

    /**
     * A section can sit in more than one block (editors move texts around in
     * the CMS): use the block that holds the old title. Otherwise the first
     * block, or for "Aanpak" the campaign block when it has media.
     *
     * @param  list<string>  $blocks
     */
    private function blockFor(object $row, ?string $oldTitle, array $blocks, bool $isApproach): string
    {
        foreach ($blocks as $block) {
            if (filled($oldTitle) && $this->normalize((string) $row->{"{$block}_title"}) === $this->normalize($oldTitle)) {
                return $block;
            }
        }

        if ($isApproach) {
            return filled($row->campaign_media) || filled($row->campaign_title) ? 'campaign' : 'highlight';
        }

        return $blocks[0];
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function applyJob(array $job): void
    {
        $updated = DB::table('job_listings')->where('slug', $job['slug'])->update([
            'title' => $job['title'],
            'job_title' => $job['job_title'],
            'short_description' => $job['short_description'] !== '' ? $job['short_description'] : null,
            'tags' => json_encode($job['tags']),
            'body' => $job['body'],
            'updated_at' => now(),
        ]);

        if ($updated === 0) {
            $this->skipped[] = "Vacature {$job['slug']} niet gevonden";
        }
    }

    /**
     * @param  array{set?: string, find?: string, replace?: string}  $operation
     */
    private function change(string $value, array $operation, string $label): ?string
    {
        if (array_key_exists('set', $operation)) {
            return $operation['set'];
        }

        $pattern = '/'.strtr(preg_quote((string) $operation['find'], '/'), ["'" => "['’]", '’' => "['’]"]).'/u';
        $count = 0;
        $updated = preg_replace_callback($pattern, fn (): string => (string) $operation['replace'], $value, 1, $count);

        if ($count === 0 || $updated === null) {
            $this->skipped[] = "{$label}: tekst niet gevonden";

            return null;
        }

        return $updated;
    }

    private function normalize(string $text): string
    {
        return mb_strtolower(rtrim(str_replace(['’', "\u{00a0}"], ["'", ' '], trim($text)), '.'));
    }
}
