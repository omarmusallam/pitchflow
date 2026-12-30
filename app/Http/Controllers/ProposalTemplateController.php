<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsProposals;
use App\Models\Proposal;
use App\Models\ProposalTemplate;
use App\Services\ProposalContent;
use App\Support\StarterTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProposalTemplateController extends Controller
{
    use GuardsProposals;

    public function index(): View
    {
        return view('templates.index', [
            'templates' => auth()->user()->workspace->templates()->orderBy('name')->get(),
            'starters' => StarterTemplates::names(),
        ]);
    }

    public function store(Proposal $proposal, ProposalContent $content): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $templates = auth()->user()->workspace->templates();

        if ($templates->count() >= ProposalTemplate::MAX_PER_WORKSPACE) {
            return back()->with('error', 'You reached the limit of '.ProposalTemplate::MAX_PER_WORKSPACE.' templates. Delete one first.');
        }

        $templates->create(['name' => $proposal->title, 'content' => $content->extract($proposal)]);

        return redirect()->route('templates.index')->with('success', 'Template saved. You can give it a clearer name here.');
    }

    public function update(Request $request, ProposalTemplate $template): RedirectResponse
    {
        $this->authorizeTemplate($template);

        $template->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return redirect()->route('templates.index')->with('success', 'Template renamed.');
    }

    public function destroy(ProposalTemplate $template): RedirectResponse
    {
        $this->authorizeTemplate($template);

        $template->delete();

        return redirect()->route('templates.index')->with('success', 'Template deleted. Existing proposals did not change.');
    }

    private function authorizeTemplate(ProposalTemplate $template): void
    {
        abort_unless($template->workspace_id === auth()->user()->workspace->id, 403);
    }
}
