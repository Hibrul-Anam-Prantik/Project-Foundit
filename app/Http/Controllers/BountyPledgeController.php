<?php

namespace App\Http\Controllers;

use App\Http\Requests\BountyPledge\StoreBountyPledgeRequest;
use App\Http\Requests\BountyPledge\UpdateBountyPledgeRequest;
use App\Models\BountyPledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * R10: Bounty Pledge Controller.
 *
 * Manages reward pledges (pledge-only, no payment gateway) offered by students
 * for lost items and displayed on the campus Bounty Board.
 */
class BountyPledgeController extends Controller
{
    /**
     * Display the Bounty Board with search, status, and "My Pledges" filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BountyPledge::class);

        $user = $request->user();
        $filters = $request->only(['search', 'status', 'mine']);
        $filters['user_id'] = $user->id;

        $relations = ['user'];
        if (Schema::hasTable('lost_reports')) {
            $relations[] = 'lostReport';
        }

        $pledges = BountyPledge::query()
            ->with($relations)
            ->filter($filters)
            ->latest('pledged_at')
            ->paginate(9)
            ->withQueryString();

        $statusTotals = BountyPledge::query()
            ->selectRaw('status, COUNT(*) as total, COALESCE(SUM(amount), 0) as sum_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $counts = [
            'total' => (int) $statusTotals->sum('total'),
            'active' => (int) ($statusTotals[BountyPledge::STATUS_ACTIVE]->total ?? 0),
            'fulfilled' => (int) ($statusTotals[BountyPledge::STATUS_FULFILLED]->total ?? 0),
            'withdrawn' => (int) ($statusTotals[BountyPledge::STATUS_WITHDRAWN]->total ?? 0),
            'active_amount' => (float) ($statusTotals[BountyPledge::STATUS_ACTIVE]->sum_amount ?? 0),
        ];

        return view('bounties.index', [
            'pledges' => $pledges,
            'counts' => $counts,
            'statuses' => BountyPledge::STATUSES,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new reward pledge.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', BountyPledge::class);

        return view('bounties.create', [
            'lostReports' => BountyPledge::availableLostReportsForUser((int) $request->user()->id),
            'preselectedReportId' => $request->query('lost_report_id'),
        ]);
    }

    /**
     * Store a newly created reward pledge in MySQL.
     */
    public function store(StoreBountyPledgeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pledge = BountyPledge::create([
            'user_id' => $request->user()->id,
            'lost_report_id' => (int) $validated['lost_report_id'],
            'amount' => $validated['amount'],
            'currency' => 'BDT',
            'message' => $validated['message'] ?? null,
            'status' => BountyPledge::STATUS_ACTIVE,
            'pledged_at' => now(),
        ]);

        return redirect()
            ->route('bounties.show', $pledge)
            ->with('status_message', 'Reward pledge posted to the Bounty Board (pledge only, no online payment).');
    }

    /**
     * Display a specific bounty pledge and its linked lost item summary.
     */
    public function show(BountyPledge $bounty): View
    {
        $this->authorize('view', $bounty);

        $bounty->load('user');
        if (Schema::hasTable('lost_reports')) {
            $bounty->load('lostReport');
        }

        return view('bounties.show', [
            'pledge' => $bounty,
        ]);
    }

    /**
     * Show the form for editing an existing bounty pledge.
     */
    public function edit(BountyPledge $bounty): View
    {
        $this->authorize('update', $bounty);

        return view('bounties.edit', [
            'pledge' => $bounty,
            'statuses' => BountyPledge::STATUSES,
        ]);
    }

    /**
     * Update an existing bounty pledge.
     */
    public function update(UpdateBountyPledgeRequest $request, BountyPledge $bounty): RedirectResponse
    {
        $validated = $request->validated();

        $bounty->update([
            'amount' => $validated['amount'],
            'message' => $validated['message'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('bounties.show', $bounty)
            ->with('status_message', 'Bounty pledge updated successfully.');
    }

    /**
     * Quick-withdraw an active bounty pledge.
     */
    public function withdraw(BountyPledge $bounty): RedirectResponse
    {
        $this->authorize('update', $bounty);

        $bounty->withdraw();

        return redirect()
            ->route('bounties.show', $bounty)
            ->with('status_message', 'Bounty pledge has been withdrawn.');
    }

    /**
     * Delete a bounty pledge record.
     */
    public function destroy(BountyPledge $bounty): RedirectResponse
    {
        $this->authorize('delete', $bounty);

        $bounty->delete();

        return redirect()
            ->route('bounties.index')
            ->with('status_message', 'Bounty pledge deleted.');
    }
}
