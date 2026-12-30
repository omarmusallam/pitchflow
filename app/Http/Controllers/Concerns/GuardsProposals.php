<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Proposal;
use Illuminate\Http\Exceptions\HttpResponseException;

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

        if ($proposal->isFinalized()) {
            throw new HttpResponseException(
                redirect()
                    ->route('proposals.show', $proposal)
                    ->with('error', 'This proposal is '.$proposal->status.' and locked. Reopen it to make changes.')
            );
        }
    }
}
