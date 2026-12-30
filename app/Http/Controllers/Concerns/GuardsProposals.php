<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Proposal;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait GuardsProposals
{
    protected function authorizeProposal(Proposal $proposal): void
    {
        abort_unless(
            $proposal->workspace_id === auth()->user()->workspace->id,
            403
        );
    }

    /**
     * A proposal the client has answered is a record of what was agreed,
     * so it stays as it is until the owner explicitly reopens it.
     */
    protected function authorizeEditableProposal(Proposal $proposal): void
    {
        $this->authorizeProposal($proposal);

        $this->ensureNotLocked($proposal);
    }

    /**
     * Change a proposal and its content as one step.
     *
     * The row stays locked meanwhile, so a client cannot accept half of a
     * change, and a change that leaves a sent proposal invalid is undone.
     */
    protected function changeProposal(Proposal $proposal, Closure $change): void
    {
        DB::transaction(function () use ($proposal, $change) {
            $current = Proposal::lockForUpdate()->findOrFail($proposal->id);

            $this->ensureNotLocked($current);

            $change($current);

            $current->recalculateTotals();

            if ($current->status !== 'draft' && $problems = $current->contentProblems()) {
                throw ValidationException::withMessages([
                    'proposal' => 'Your client can already see this proposal. '.implode(' ', $problems),
                ]);
            }
        });
    }

    private function ensureNotLocked(Proposal $proposal): void
    {
        if ($proposal->isFinalized()) {
            throw new HttpResponseException(
                redirect()
                    ->route('proposals.show', $proposal)
                    ->with('error', 'This proposal is '.$proposal->status.' and locked. Reopen it to make changes.')
            );
        }
    }
}
