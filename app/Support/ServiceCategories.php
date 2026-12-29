<?php

namespace App\Support;

/**
 * The three service categories of the cases filter (feedback 28-12). A case
 * falls under a category when one of its services belongs to it; the separate
 * services stay on the case itself.
 */
class ServiceCategories
{
    /**
     * @var array<string, list<string>>
     */
    public const CATEGORIES = [
        'Brand' => ['Positioning', 'Design', 'Advertising', 'Social', 'PR', 'Activation'],
        'Experience' => ['CX', 'Experiential', 'Spatial design'],
        'Employee' => ['EX', 'Internal comms', 'Training'],
    ];

    /**
     * Categories of a case, in filter order.
     *
     * @param  array<int, string>|null  $services
     * @return list<string>
     */
    public static function for(?array $services): array
    {
        $normalized = collect($services ?? [])
            ->map(fn (string $service): string => self::normalize($service))
            ->all();

        return collect(self::CATEGORIES)
            ->filter(fn (array $members): bool => collect($members)
                ->contains(fn (string $member): bool => in_array(self::normalize($member), $normalized, true)))
            ->keys()
            ->values()
            ->all();
    }

    private static function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
