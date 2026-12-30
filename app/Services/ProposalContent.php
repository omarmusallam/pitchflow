<?php

namespace App\Services;

use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\ProposalSection;
use Illuminate\Support\Facades\DB;

/**
 * The reusable part of a proposal: what templates store, what a copy
 * receives and what the assistant writes.
 *
 * @phpstan-type Content array{
 *     intro_message?: string|null,
 *     sections: list<array{type: string|null, title: string, content: string|null}>,
 *     items: list<array{name: string, description: string|null, quantity: float|string, unit_price: float|string}>
 * }
 */
class ProposalContent
{
    /**
     * @return Content
     */
    public function extract(Proposal $proposal): array
    {
        return [
            'intro_message' => $proposal->intro_message,
            'sections' => $proposal->sections
                ->map(fn (ProposalSection $section) => $section->only(['type', 'title', 'content']))->all(),
            'items' => $proposal->items
                ->map(fn (ProposalItem $item) => $item->only(['name', 'description', 'quantity', 'unit_price']))->all(),
        ];
    }

    /**
     * Add content to a proposal that has none yet.
     *
     * @param  Content  $content
     */
    public function fill(Proposal $proposal, array $content): void
    {
        DB::transaction(function () use ($proposal, $content) {
            if (! $proposal->intro_message) {
                $proposal->update(['intro_message' => $content['intro_message'] ?? null]);
            }

            foreach (array_values($content['sections']) as $index => $section) {
                $proposal->sections()->create([...$section, 'sort_order' => $index + 1]);
            }

            foreach (array_values($content['items']) as $index => $item) {
                $proposal->items()->create([
                    ...$item,
                    'total' => round((float) $item['quantity'] * (float) $item['unit_price'], 2),
                    'sort_order' => $index + 1,
                ]);
            }

            $proposal->recalculateTotals();
        });
    }
}
