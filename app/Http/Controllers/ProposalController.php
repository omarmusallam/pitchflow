<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsProposals;
use App\Http\Requests\StoreProposalRequest;
use App\Http\Requests\UpdateProposalRequest;
use App\Mail\ProposalMail;
use App\Models\Proposal;
use App\Notifications\ProposalAnswered;
use App\Notifications\ProposalViewed;
use App\Services\ProposalActivityService;
use App\Services\ProposalContent;
use App\Services\ProposalMessage;
use App\Support\Money;
use App\Support\PdfText;
use App\Support\StarterTemplates;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ProposalController extends Controller
{
    use GuardsProposals;

    public function index(): View
    {
        $workspace = auth()->user()->workspace;

        $search = request('search');
        $status = request('status');
        $clientId = request('client_id');
        $sort = request('sort', 'newest');
        $quick = request('quick');
        $alert = request('alert');

        $query = $workspace->proposals()
            ->with('client')
            ->when($search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('title', 'like', '%'.$search.'%')
                        ->orWhere('notes', 'like', '%'.$search.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($search) {
                            $clientQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('company', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->when($clientId, fn ($query, $clientId) => $query->where('client_id', $clientId))
            ->when($alert, function ($query, $alert) {
                return match ($alert) {
                    'follow_up_due' => $query->followUpDue(),
                    'expiring' => $query->expiringSoon(),
                    'viewed_pending' => $query->viewedPending(),
                    'stale_sent' => $query->staleSent(),
                    default => $query,
                };
            })
            ->when($quick, function ($query, $quick) {
                return match ($quick) {
                    'pipeline' => $query->whereIn('status', ['draft', 'sent', 'viewed']),
                    'accepted' => $query->where('status', 'accepted'),
                    'rejected' => $query->where('status', 'rejected'),
                    'viewed' => $query->where('status', 'viewed'),
                    'archived' => $query->onlyTrashed(),
                    default => $query,
                };
            });

        $query = match ($sort) {
            'oldest' => $query->oldest(),
            'highest_value' => $query->orderByDesc('total'),
            'lowest_value' => $query->orderBy('total'),
            'title_asc' => $query->orderBy('title'),
            'title_desc' => $query->orderByDesc('title'),
            default => $query->latest(),
        };

        $proposals = $query
            ->paginate(12)
            ->withQueryString();

        $clients = $workspace->clients()->orderBy('name')->get();

        $statusCounts = $workspace->proposals()->groupBy('status')->selectRaw('status, count(*) as proposals_count')->pluck('proposals_count', 'status');

        $totalProposals = $statusCounts->sum();
        $acceptedCount = $statusCounts->get('accepted', 0);
        $rejectedCount = $statusCounts->get('rejected', 0);
        $pipelineCount = $statusCounts->only(['draft', 'sent', 'viewed'])->sum();
        $acceptedRevenue = Money::formatTotals(
            $workspace->proposals()->where('status', 'accepted')->totalsByCurrency(),
            $workspace->default_currency
        );

        return view('proposals.index', compact(
            'proposals',
            'clients',
            'search',
            'status',
            'clientId',
            'sort',
            'quick',
            'alert',
            'totalProposals',
            'acceptedCount',
            'rejectedCount',
            'pipelineCount',
            'acceptedRevenue'
        ));
    }

    public function create(): View
    {
        $workspace = auth()->user()->workspace;

        $clients = $workspace->clients()
            ->orderBy('name')
            ->get();

        $defaultValidUntil = today()->addDays($workspace->default_validity_days);

        return view('proposals.create', [
            'workspace' => $workspace,
            'clients' => $clients,
            'defaultValidUntil' => $defaultValidUntil,
            'starters' => StarterTemplates::names(),
            'templates' => $workspace->templates()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreProposalRequest $request, ProposalContent $content): RedirectResponse
    {
        $workspace = auth()->user()->workspace;
        $data = $request->validated();

        $proposal = $workspace->proposals()->create([
            'client_id' => $data['client_id'],
            'title' => $data['title'],
            'status' => 'draft',
            'intro_message' => $data['intro_message'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
            'discount' => $data['discount'] ?? 0,
            'currency' => $data['currency'],
            'language' => $data['language'],
            'tax_rate' => $data['tax_rate'] ?? 0,
            'subtotal' => 0,
            'total' => 0,
            'notes' => $data['notes'] ?? null,
            'public_token' => (string) Str::uuid(),
        ]);

        if ($template = $request->templateContent()) {
            $content->fill($proposal, $template);
        }

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_created',
            'Proposal created',
            'A new proposal was created in the workspace.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal created successfully.');
    }

    public function show(Proposal $proposal): View
    {
        $this->authorizeProposal($proposal);

        $proposal->load([
            'client',
            'sections',
            'items',
            'activities',
        ]);

        return view('proposals.show', compact('proposal'));
    }

    public function edit(Proposal $proposal): View
    {
        $this->authorizeEditableProposal($proposal);

        $workspace = auth()->user()->workspace;

        $clients = $workspace->clients()
            ->withTrashed()
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $proposal->client_id))
            ->orderBy('name')
            ->get();

        return view('proposals.edit', compact('workspace', 'proposal', 'clients'));
    }

    public function update(UpdateProposalRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeEditableProposal($proposal);

        $data = $request->validated();

        $this->changeProposal($proposal, fn (Proposal $current) => $current->update([
            'client_id' => $data['client_id'],
            'title' => $data['title'],
            'intro_message' => $data['intro_message'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
            'discount' => $data['discount'] ?? 0,
            'currency' => $data['currency'],
            'language' => $data['language'],
            'tax_rate' => $data['tax_rate'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]));

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_updated',
            'Proposal updated',
            'Proposal details were updated.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal updated successfully.');
    }

    public function destroy(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $proposal->delete();

        return redirect()
            ->route('proposals.index')
            ->with('success', 'Proposal archived. You can restore it from the Archived view.');
    }

    public function duplicate(Proposal $proposal, ProposalContent $content): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $copy = DB::transaction(function () use ($proposal, $content) {
            $copy = $proposal->workspace->proposals()->create([
                ...$proposal->only(['client_id', 'intro_message', 'currency', 'language', 'tax_rate', 'discount', 'notes']),
                'title' => Str::limit($proposal->title, 245, '').' (copy)',
                'status' => 'draft',
                'valid_until' => today()->addDays($proposal->workspace->default_validity_days),
                'public_token' => (string) Str::uuid(),
            ]);

            $content->fill($copy, $content->extract($proposal));

            return $copy;
        });

        app(ProposalActivityService::class)->log(
            $copy,
            'proposal_created',
            'Proposal created',
            'Copied from: '.$proposal->title
        );

        return redirect()
            ->route('proposals.edit', $copy)
            ->with('success', 'This is a copy. Check the title, the client and the date.');
    }

    public function restore(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $proposal->restore();

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal restored.');
    }

    public function preview(Proposal $proposal): View
    {
        $this->authorizeProposal($proposal);

        $proposal->load([
            'client',
            'sections',
            'items',
            'workspace',
        ]);

        app()->setLocale($proposal->language);

        return view('proposals.public', ['proposal' => $proposal, 'isOwner' => true, 'isPreview' => true]);
    }

    public function publicShow(Request $request, string $token): View|Response
    {
        $proposal = Proposal::with([
            'client',
            'sections',
            'items',
            'workspace',
        ])->where('public_token', $token)->firstOrFail();

        $isOwner = $this->isOwnedByCurrentUser($proposal);
        app()->setLocale($proposal->language);

        if ($proposal->status === 'draft' && ! $isOwner) {
            return response()->view('proposals.unavailable', status: 404);
        }

        if (! $isOwner && ! $this->isAutomatedVisit($request)) {
            $this->recordFirstView($proposal);
        }

        return view('proposals.public', ['proposal' => $proposal, 'isOwner' => $isOwner, 'isPreview' => false]);
    }

    /**
     * The status changes in one query, so two visits at the same moment
     * are still recorded and announced once.
     */
    protected function recordFirstView(Proposal $proposal): void
    {
        $isFirstView = Proposal::whereKey($proposal->id)->where('status', 'sent')->update(['status' => 'viewed']) === 1;

        if (! $isFirstView) {
            return;
        }

        $proposal->status = 'viewed';
        $proposal->syncOriginal();

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_viewed',
            'Proposal viewed',
            'The public proposal link was opened by the client.'
        );

        $proposal->workspace->owner->notify(new ProposalViewed($proposal));
    }

    /**
     * Chat and mail apps open links on their own to build a preview.
     */
    protected function isAutomatedVisit(Request $request): bool
    {
        return $request->isMethod('HEAD')
            || $request->headers->has('Purpose')
            || str_contains((string) $request->header('Sec-Purpose'), 'prefetch')
            || preg_match('/bot|crawl|spider|preview|whatsapp|facebookexternalhit|curl|wget|python/i', (string) $request->userAgent()) === 1;
    }

    public function regenerateToken(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $proposal->update([
            'public_token' => (string) Str::uuid(),
        ]);

        app(ProposalActivityService::class)->log(
            $proposal,
            'public_link_regenerated',
            'Public link regenerated',
            'A new public sharing link was generated for this proposal.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Public link regenerated successfully.');
    }

    public function acceptPublic(Request $request, string $token): RedirectResponse
    {
        return $this->recordClientDecision($request, $token, 'accepted');
    }

    public function rejectPublic(Request $request, string $token): RedirectResponse
    {
        return $this->recordClientDecision($request, $token, 'rejected');
    }

    /**
     * The row is locked so that two answers sent at the same moment
     * cannot both be recorded.
     */
    protected function recordClientDecision(Request $request, string $token, string $decision): RedirectResponse
    {
        app()->setLocale(Proposal::where('public_token', $token)->firstOrFail()->language);

        $answer = $request->validate([
            'name' => [$decision === 'accepted' ? 'required' : 'nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ], ['required' => __('client.name_required'), 'max' => __('client.too_long')]);

        [$key, $message] = DB::transaction(function () use ($request, $token, $decision, $answer) {
            $proposal = Proposal::where('public_token', $token)->lockForUpdate()->firstOrFail();

            $problem = match (true) {
                $this->isOwnedByCurrentUser($proposal) => 'This is how your client sees the proposal. Only the client can answer it from this page.',
                $proposal->status === 'draft' => abort(404),
                $proposal->isFinalized() => __('client.already_final'),
                $proposal->isExpired() => __('client.expired_short'),
                ! hash_equals($proposal->contentFingerprint(), (string) $request->input('version')) => __('client.changed'),
                default => null,
            };

            if ($problem !== null) {
                return ['public_notice', $problem];
            }

            $proposal->update([
                'status' => $decision,
                'decided_at' => now(),
                'decided_by_name' => $answer['name'] ?? null,
                'decision_note' => $answer['reason'] ?? null,
            ]);

            app(ProposalActivityService::class)->log(
                $proposal,
                'proposal_'.$decision,
                'Proposal '.$decision,
                ($proposal->decided_by_name ?: 'The client').' '.$decision.' this proposal from the public page.'
                    .($proposal->decision_note ? ' Reason: '.$proposal->decision_note : ''),
                ['total' => $proposal->total, 'currency' => $proposal->currency, 'version' => $proposal->contentFingerprint()]
            );

            $proposal->workspace->owner->notify(new ProposalAnswered($proposal, $decision));

            return ['public_success', $decision === 'accepted'
                ? __('client.thanks_accepted') : __('client.thanks_rejected')];
        });

        return redirect()
            ->route('proposals.public', $token)
            ->with($key, $message);
    }

    protected function isOwnedByCurrentUser(Proposal $proposal): bool
    {
        return auth()->check() && auth()->user()->workspace?->id === $proposal->workspace_id;
    }

    /**
     * For answers that arrive by phone, chat or in a meeting.
     */
    public function recordDecision(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeEditableProposal($proposal);

        $decision = $request->validate(['decision' => ['required', 'in:accepted,rejected']])['decision'];

        $recorded = Proposal::whereKey($proposal->id)->awaitingAnswer()->update([
            'status' => $decision,
            'decided_at' => now(),
        ]) === 1;

        if (! $recorded) {
            return redirect()
                ->route('proposals.show', $proposal)
                ->with('error', 'Only a sent proposal without an answer can be marked as '.$decision.'.');
        }

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_'.$decision,
            'Proposal '.$decision,
            'The owner recorded that the client '.$decision.' this proposal outside of the public page.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal marked as '.$decision.'.');
    }

    public function reopen(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        if (! $proposal->isFinalized()) {
            return redirect()
                ->route('proposals.show', $proposal)
                ->with('error', 'Only accepted or rejected proposals can be reopened.');
        }

        $previousStatus = $proposal->status;

        $proposal->update([
            'status' => 'draft',
            'decided_at' => null,
            'decided_by_name' => null,
            'decision_note' => null,
        ]);

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_reopened',
            'Proposal reopened',
            'The proposal was '.$previousStatus.' and is a draft again. The client has to review and answer it again.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal reopened as a draft. Send it again when it is ready.');
    }

    public function send(Proposal $proposal): RedirectResponse
    {
        $this->authorizeSending($proposal);

        $this->markAsSent(
            $proposal,
            'proposal_sent',
            'Proposal sent',
            'The proposal was marked as sent and is ready to be shared with the client.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal marked as sent. Your client can open the public link now.');
    }

    public function sendScreen(Proposal $proposal): View
    {
        $this->authorizeProposal($proposal);

        $message = new ProposalMessage($proposal);
        $recipientEmail = old('recipient_email', $message->recipient());
        $subject = old('subject', $message->subject());
        $body = old('message', $message->body());

        return view('proposals.send', [
            'proposal' => $proposal,
            'recipientEmail' => $recipientEmail,
            'subject' => $subject,
            'message' => $body,
            'gmailComposeUrl' => ProposalMessage::gmailUrl($recipientEmail, $subject, $body),
            'problems' => $proposal->isFinalized() ? [] : $proposal->sendingProblems(),
            'mailIsConfigured' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public function sendEmail(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeSending($proposal);

        $validated = $this->validateMessage($request);

        try {
            Mail::to($validated['recipient_email'])->send(
                new ProposalMail($proposal, $validated['subject'], $validated['message'])
            );
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()
                ->route('proposals.send-screen', $proposal)
                ->withInput()
                ->with('error', 'The email could not be sent, so the proposal was not marked as sent. Please try again or use Gmail.');
        }

        $this->markAsSent(
            $proposal,
            'proposal_sent',
            'Proposal sent by email',
            'The proposal was emailed to '.$validated['recipient_email'].'.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Proposal sent to '.$validated['recipient_email'].'.');
    }

    public function prepareEmailDraft(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeSending($proposal);

        $validated = $this->validateMessage($request);

        $this->markAsSent(
            $proposal,
            'proposal_email_draft_prepared',
            'Proposal email draft prepared',
            'A proposal email draft was prepared for the client: '.$validated['recipient_email']
        );

        return redirect()
            ->route('proposals.send-screen', $proposal)
            ->with('success', 'Email draft prepared successfully.')
            ->with('email_draft', [
                ...$validated,
                'gmail_compose_url' => ProposalMessage::gmailUrl(
                    $validated['recipient_email'], $validated['subject'], $validated['message']
                ),
            ]);
    }

    /**
     * @return array{recipient_email: string, subject: string, message: string}
     */
    protected function validateMessage(Request $request): array
    {
        return $request->validate([
            'recipient_email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
        ]);
    }

    protected function authorizeSending(Proposal $proposal): void
    {
        $this->authorizeEditableProposal($proposal);

        if ($problems = $proposal->sendingProblems()) {
            throw new HttpResponseException(
                back(fallback: route('proposals.show', $proposal))
                    ->withInput()
                    ->with('error', 'This proposal is not ready to be sent. '.implode(' ', $problems))
            );
        }
    }

    /**
     * Skips proposals the client answered in the meantime.
     */
    protected function markAsSent(Proposal $proposal, string $type, string $label, string $description): void
    {
        Proposal::whereKey($proposal->id)
            ->whereNotIn('status', ['accepted', 'rejected'])
            ->update(['status' => 'sent', 'sent_at' => now()]);

        app(ProposalActivityService::class)->log($proposal, $type, $label, $description);
    }

    protected function buildProposalPdf(Proposal $proposal)
    {
        $proposal->load([
            'client',
            'sections',
            'items',
            'workspace',
        ]);

        // Embed only the characters in use: about 1 MB smaller per document.
        $pdf = app('dompdf.wrapper')->setOption('enable_font_subsetting', true);

        return $proposal->inClientLanguage(fn () => $pdf->loadView('proposals.pdf', [
            'proposal' => $proposal,
            'pdfText' => new PdfText($pdf->getDomPDF()->getFontMetrics()),
        ]))->setPaper('a4', 'portrait');
    }

    protected function pdfFilename(Proposal $proposal): string
    {
        $slug = Str::slug($proposal->title) ?: (string) $proposal->id;

        return $slug.'-proposal.pdf';
    }

    public function viewPdf(Proposal $proposal): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeProposal($proposal);

        $pdf = $this->buildProposalPdf($proposal);

        return $pdf->stream($this->pdfFilename($proposal));
    }

    public function downloadPdf(Proposal $proposal): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeProposal($proposal);

        $pdf = $this->buildProposalPdf($proposal);

        return $pdf->download($this->pdfFilename($proposal));
    }

    public function deliveryCenter(Proposal $proposal): View
    {
        $this->authorizeProposal($proposal);

        $proposal->load([
            'client',
            'activities',
        ]);

        $message = new ProposalMessage($proposal);

        return view('proposals.delivery-center', [
            'proposal' => $proposal,
            'recipientEmail' => $message->recipient(),
            'subject' => $message->subject(),
            'message' => $message->body(),
            'gmailComposeUrl' => ProposalMessage::gmailUrl($message->recipient(), $message->subject(), $message->body()),
        ]);
    }

    public function markPreparedForDelivery(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_prepared_for_delivery',
            'Proposal prepared for delivery',
            'The proposal delivery assets were reviewed and prepared for sending.'
        );

        return redirect()
            ->route('proposals.delivery-center', $proposal)
            ->with('success', 'Proposal marked as prepared for delivery.');
    }

    public function markFollowedUp(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $proposal->update([
            'followed_up_at' => now(),
            'follow_up_remind_at' => null,
            'follow_up_reminded_at' => null,
        ]);

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_followed_up',
            'Proposal followed up',
            'A follow-up action was recorded for this proposal.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Follow-up marked successfully.');
    }

    public function snoozeFollowUp(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $remindAt = now()->addDays((int) $validated['days']);

        $proposal->update([
            'follow_up_remind_at' => $remindAt,
            'follow_up_reminded_at' => null,
        ]);

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_follow_up_snoozed',
            'Follow-up reminder snoozed',
            'The follow-up reminder was snoozed until '.$remindAt->format('M d, Y h:i A').'.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Follow-up reminder snoozed successfully.');
    }

    public function updateFollowUpNote(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposal($proposal);

        $validated = $request->validate([
            'follow_up_note' => ['nullable', 'string', 'max:10000'],
        ]);

        $proposal->update([
            'follow_up_note' => $validated['follow_up_note'],
        ]);

        app(ProposalActivityService::class)->log(
            $proposal,
            'proposal_follow_up_note_updated',
            'Follow-up note updated',
            'The follow-up note for this proposal was updated.'
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('success', 'Follow-up note updated successfully.');
    }
}
