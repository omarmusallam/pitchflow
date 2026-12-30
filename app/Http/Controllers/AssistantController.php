<?php

namespace App\Http\Controllers;

use App\Exceptions\AssistantException;
use App\Services\ProposalActivityService;
use App\Services\ProposalAssistant;
use App\Services\ProposalContent;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function create(): View
    {
        $workspace = auth()->user()->workspace;

        return view('assistant.create', [
            'workspace' => $workspace,
            'clients' => $workspace->clients()->orderBy('name')->get(),
            'isConfigured' => ProposalAssistant::isConfigured(),
        ]);
    }

    public function store(Request $request, ProposalAssistant $assistant, ProposalContent $content): RedirectResponse
    {
        $workspace = $request->user()->workspace;

        $data = $request->validate([
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('workspace_id', $workspace->id)->whereNull('deleted_at')],
            'brief' => ['required', 'string', 'min:30', 'max:8000'],
            'language' => ['required', 'in:en,ar'],
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
        ]);

        // Waiting for the provider counts as run time on Windows servers.
        set_time_limit(180);

        try {
            $draft = $assistant->draft($data['brief'], $data['language'], $data['currency']);
        } catch (AssistantException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'The assistant could not write a draft right now. Your text is still here, so you can try again.');
        }

        $proposal = DB::transaction(function () use ($workspace, $data, $draft, $content) {
            $proposal = $workspace->proposals()->create([
                'client_id' => $data['client_id'],
                'title' => $draft['title'],
                'status' => 'draft',
                'language' => $data['language'],
                'currency' => $data['currency'],
                'tax_rate' => $workspace->default_tax_rate,
                'discount' => 0,
                'valid_until' => today()->addDays($workspace->default_validity_days),
                'notes' => $this->notes($draft['questions'], $data['brief']),
                'public_token' => (string) Str::uuid(),
            ]);

            $content->fill($proposal, $draft);

            return $proposal;
        });

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_created',
            'Draft written by the assistant',
            'The first draft was generated from the request of the client.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Your draft is ready. Read every section, enter your prices, and check the open questions in the internal notes.');
    }

    /**
     * @param  list<string>  $questions
     */
    private function notes(array $questions, string $brief): string
    {
        $parts = ["Request of the client:\n".$brief];

        if ($questions !== []) {
            array_unshift($parts, "Questions to ask the client:\n- ".implode("\n- ", $questions));
        }

        return Str::limit(implode("\n\n", $parts), 10000, '');
    }
}
