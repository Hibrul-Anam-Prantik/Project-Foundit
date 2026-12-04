<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * R9: Campus Notice Board.
 *
 * Everyone who is logged in can read the board. Only security staff (and
 * admins) may publish, pin, edit, or delete notices. That rule is enforced by
 * the `role:security,admin` middleware in routes/modules/r9_notices.php.
 */
class NoticeController extends Controller
{
    /**
     * Show the notice board with pinned notices first.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'filter']);

        $notices = Notice::query()
            ->with('postedBy')
            ->filter($filters)
            ->pinnedFirst()
            ->paginate(9)
            ->withQueryString();

        $counts = [
            'total' => Notice::count(),
            'pinned' => Notice::where('is_pinned', true)->count(),
            'recent' => Notice::where('posted_at', '>=', now()->subDays(7))->count(),
        ];

        return view('notices.index', compact('notices', 'counts', 'filters'));
    }

    /**
     * Show the form for posting a new notice.
     */
    public function create(): View
    {
        return view('notices.create');
    }

    /**
     * Save a new notice and stamp the author + publish time.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        $validated['posted_by_id'] = $request->user()->id;
        $validated['posted_at'] = now();

        Notice::create($validated);

        return redirect()
            ->route('notices.index')
            ->with('status_message', 'Notice published to the board.');
    }

    /**
     * Show the form for editing an existing notice.
     */
    public function edit(Notice $notice): View
    {
        return view('notices.edit', compact('notice'));
    }

    /**
     * Save changes to an existing notice.
     */
    public function update(Request $request, Notice $notice): RedirectResponse
    {
        $notice->update($this->validatedData($request));

        return redirect()
            ->route('notices.index')
            ->with('status_message', 'Notice updated.');
    }

    /**
     * Delete a notice from the board.
     */
    public function destroy(Notice $notice): RedirectResponse
    {
        $notice->delete();

        return redirect()
            ->route('notices.index')
            ->with('status_message', 'Notice deleted.');
    }

    /**
     * Toggle a notice between pinned and normal.
     */
    public function pin(Notice $notice): RedirectResponse
    {
        $notice->update(['is_pinned' => ! $notice->is_pinned]);

        return back()->with(
            'status_message',
            $notice->is_pinned ? 'Notice pinned to the top.' : 'Notice unpinned.'
        );
    }

    /**
     * Shared validation for create and edit.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        // An unchecked checkbox is not submitted at all, so normalise it to false.
        $validated['is_pinned'] = $request->boolean('is_pinned');

        return $validated;
    }
}
