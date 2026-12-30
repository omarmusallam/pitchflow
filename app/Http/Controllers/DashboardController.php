<?php

namespace App\Http\Controllers;

use App\Models\ProposalActivity;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $workspace = $user->workspace;

        abort_unless($workspace, 404);

        $currency = $workspace->default_currency;
        $proposals = fn () => $workspace->proposals();

        $totalClients = $workspace->clients()->count();

        $statusCounts = $proposals()->groupBy('status')->selectRaw('status, count(*) as proposals_count')->pluck('proposals_count', 'status');
        $totalProposals = $statusCounts->sum();
        $draftCount = $statusCounts->get('draft', 0);
        $sentCount = $statusCounts->get('sent', 0);
        $viewedCount = $statusCounts->get('viewed', 0);
        $acceptedCount = $statusCounts->get('accepted', 0);
        $rejectedCount = $statusCounts->get('rejected', 0);

        $acceptanceRate = $totalProposals > 0
            ? round(($acceptedCount / $totalProposals) * 100, 1)
            : 0;

        $acceptedRevenue = Money::formatTotals($proposals()->where('status', 'accepted')->totalsByCurrency(), $currency);
        $pipelineValue = Money::formatTotals($proposals()->whereIn('status', ['draft', 'sent', 'viewed'])->totalsByCurrency(), $currency);

        // An average only makes sense within one currency.
        $avgProposalValue = Money::format($proposals()->where('currency', $currency)->avg('total'), $currency);

        $recentProposals = $proposals()->with('client')->latest()->limit(6)->get();
        $recentActivities = ProposalActivity::whereIn('proposal_id', $proposals()->select('id'))->latest()->limit(8)->get();

        $statusBreakdown = [
            ['label' => 'Draft', 'count' => $draftCount],
            ['label' => 'Sent', 'count' => $sentCount],
            ['label' => 'Viewed', 'count' => $viewedCount],
            ['label' => 'Accepted', 'count' => $acceptedCount],
            ['label' => 'Rejected', 'count' => $rejectedCount],
        ];

        $maxStatusCount = max(array_column($statusBreakdown, 'count')) ?: 1;

        // Proposals count in the month they were created, answers and revenue
        // in the month the client decided.
        $months = collect(range(5, 0))->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));

        $created = $proposals()->where('created_at', '>=', $months->first())->get(['created_at'])
            ->countBy(fn ($proposal) => $proposal->created_at->format('Y-m'));
        $decided = $proposals()->whereIn('status', ['accepted', 'rejected'])->where('decided_at', '>=', $months->first())
            ->get(['status', 'total', 'currency', 'decided_at'])
            ->groupBy(fn ($proposal) => $proposal->decided_at->format('Y-m'));

        $monthlyProposalSeries = $months->map(function (Carbon $month) use ($created, $decided, $currency) {
            $answers = $decided->get($month->format('Y-m'), collect());

            return [
                'label' => $month->format('M Y'),
                'short_label' => $month->format('M'),
                'total' => $created->get($month->format('Y-m'), 0),
                'accepted' => $answers->where('status', 'accepted')->count(),
                'rejected' => $answers->where('status', 'rejected')->count(),
                'revenue' => (float) $answers->where('status', 'accepted')->where('currency', $currency)->sum('total'),
            ];
        });

        $maxMonthlyProposals = max($monthlyProposalSeries->max('total'), 1);
        $maxMonthlyRevenue = max($monthlyProposalSeries->max('revenue'), 1);
        $maxMonthlyDecisionCount = max($monthlyProposalSeries->max('accepted'), $monthlyProposalSeries->max('rejected'), 1);

        $thisMonthAccepted = $decided->get(now()->format('Y-m'), collect())->where('status', 'accepted');
        $thisMonthProposalCount = $monthlyProposalSeries->last()['total'];
        $thisMonthAcceptedCount = $thisMonthAccepted->count();
        $thisMonthRevenue = Money::formatTotals($thisMonthAccepted->groupBy('currency')->map->sum('total'), $currency);
        $proposalCountDelta = $thisMonthProposalCount - $monthlyProposalSeries->slice(-2, 1)->first()['total'];

        // =========================
        // Follow-up alerts
        // =========================
        $expiringSoonProposals = $workspace->proposals()->with('client')->expiringSoon()->orderBy('valid_until')->limit(5)->get();
        $viewedPendingProposals = $workspace->proposals()->with('client')->viewedPending()->oldest('updated_at')->limit(5)->get();
        $staleSentProposals = $workspace->proposals()->with('client')->staleSent()->oldest('updated_at')->limit(5)->get();

        $followUpDueCount = $workspace->proposals()->followUpDue()->count();
        $expiringSoonCount = $proposals()->expiringSoon()->count();
        $viewedPendingCount = $proposals()->viewedPending()->count();
        $staleSentCount = $proposals()->staleSent()->count();
        $totalFollowUpAlerts = $followUpDueCount + $expiringSoonCount + $viewedPendingCount + $staleSentCount;

        return view('dashboard', compact(
            'currency',
            'totalClients',
            'totalProposals',
            'draftCount',
            'sentCount',
            'viewedCount',
            'acceptedCount',
            'rejectedCount',
            'acceptanceRate',
            'acceptedRevenue',
            'pipelineValue',
            'avgProposalValue',
            'recentProposals',
            'recentActivities',
            'statusBreakdown',
            'maxStatusCount',
            'monthlyProposalSeries',
            'maxMonthlyProposals',
            'maxMonthlyRevenue',
            'maxMonthlyDecisionCount',
            'thisMonthProposalCount',
            'thisMonthAcceptedCount',
            'thisMonthRevenue',
            'proposalCountDelta',
            'expiringSoonProposals',
            'viewedPendingProposals',
            'staleSentProposals',
            'followUpDueCount',
            'expiringSoonCount',
            'viewedPendingCount',
            'staleSentCount',
            'totalFollowUpAlerts'
        ));
    }
}
