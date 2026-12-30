<?php

namespace App\Support;

use App\Enums\CaseStatus;
use App\Models\CaseStudy;

/**
 * A case linked to a content block (About case images, the CXbyEX case card):
 * the block takes its labels (the case's services) and its link from the case.
 */
class LinkedCase
{
    public function __construct(private ?CaseStudy $case) {}

    public static function find(mixed $id): self
    {
        return new self(filled($id) ? CaseStudy::query()->find($id, ['id', 'slug', 'status', 'touchpoints']) : null);
    }

    /**
     * The case's services; without a linked case (or when it has none) the
     * block's own tags.
     *
     * @param  array<int, string>|null  $fallback
     * @return list<string>
     */
    public function labels(?array $fallback = []): array
    {
        $labels = $this->case?->touchpoints ?? [];

        return array_values(array_filter($labels !== [] ? $labels : ($fallback ?? []), 'filled'));
    }

    /**
     * Link to the case page, only when the case is published.
     */
    public function url(): ?string
    {
        return $this->case && $this->case->status === CaseStatus::Published
            ? route('cases.show', $this->case, absolute: false)
            : null;
    }
}
