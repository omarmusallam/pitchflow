<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsProposals;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Services\ProposalActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProposalItemController extends Controller
{
    use GuardsProposals;

    public function create(Proposal $proposal): View
    {
        $this->authorizeEditableProposal($proposal);

        return view('proposal-items.create', compact('proposal'));
    }

    public function store(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeEditableProposal($proposal);

        $validated = $this->validateItem($request);

        $this->changeProposal($proposal, fn (Proposal $current) => $current->items()->create([
            ...$validated,
            'sort_order' => ($current->items()->max('sort_order') ?? 0) + 1,
        ]));

        app(ProposalActivityService::class)->log(
            $proposal,
            'pricing_item_added',
            'Pricing item added',
            'A new pricing item was added: '.$validated['name']
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Pricing item added successfully.');
    }

    public function edit(Proposal $proposal, ProposalItem $item): View
    {
        $this->authorizeEditableProposal($proposal);
        $this->authorizeItem($proposal, $item);

        return view('proposal-items.edit', compact('proposal', 'item'));
    }

    public function update(Request $request, Proposal $proposal, ProposalItem $item): RedirectResponse
    {
        $this->authorizeEditableProposal($proposal);
        $this->authorizeItem($proposal, $item);

        $validated = $this->validateItem($request);

        $this->changeProposal($proposal, fn () => $item->update($validated));

        app(ProposalActivityService::class)->log(
            $proposal,
            'pricing_item_updated',
            'Pricing item updated',
            'A pricing item was updated: '.$validated['name']
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Pricing item updated successfully.');
    }

    public function destroy(Proposal $proposal, ProposalItem $item): RedirectResponse
    {
        $this->authorizeEditableProposal($proposal);
        $this->authorizeItem($proposal, $item);

        $itemName = $item->name;

        $this->changeProposal($proposal, fn () => $item->delete());

        app(ProposalActivityService::class)->log(
            $proposal,
            'pricing_item_deleted',
            'Pricing item deleted',
            'A pricing item was deleted: '.$itemName
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Pricing item deleted successfully.');
    }

    protected function authorizeItem(Proposal $proposal, ProposalItem $item): void
    {
        abort_unless(
            $item->proposal_id === $proposal->id,
            404
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateItem(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.Proposal::MAX_AMOUNT],
        ]);

        $total = round($validated['quantity'] * $validated['unit_price'], 2);

        if ($total > Proposal::MAX_AMOUNT) {
            throw ValidationException::withMessages([
                'unit_price' => 'The item total cannot be higher than '.number_format(Proposal::MAX_AMOUNT, 2).'.',
            ]);
        }

        return [...$validated, 'total' => $total];
    }
}
