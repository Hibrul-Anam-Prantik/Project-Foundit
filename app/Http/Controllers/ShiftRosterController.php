<?php

namespace App\Http\Controllers;

use App\Models\ShiftRoster;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * R20: Coordinator Shift Roster.
 *
 * System admins can manage every shift. Class coordinators can create,
 * view, edit and delete only their own shifts. Access rules are enforced
 * by the middleware in routes/modules/r20_shifts.php and the ownership
 * checks in this controller.
 */
class ShiftRosterController extends Controller
{
    /**
     * Show the roster. Admins see every shift; class coordinators only see
     * their own.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        $shifts = ShiftRoster::query()
            ->with('coordinator')
            ->when(! $isAdmin, fn ($query) => $query->where('coordinator_id', $user->id))
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->get();

        // "Today" and "Upcoming" follow Dhaka time, not the server timezone.
        $now = Carbon::now('Asia/Dhaka');

        $counts = [
            'total' => $shifts->count(),
            'today' => $shifts->filter(
                fn (ShiftRoster $shift) => $shift->shift_date->format('Y-m-d') === $now->toDateString()
            )->count(),
            'upcoming' => $shifts->filter(function (ShiftRoster $shift) use ($now) {
                // A shift counts as upcoming only if its start time is still
                // in the future (in Dhaka time).
                $startsAt = Carbon::parse(
                    $shift->shift_date->format('Y-m-d').' '.$shift->start_time,
                    'Asia/Dhaka'
                );

                return $startsAt->greaterThan($now);
            })->count(),
        ];

        return view('shifts.index', compact('shifts', 'counts', 'isAdmin'));
    }

    /**
     * Show the form for adding a shift.
     */
    public function create(Request $request): View
    {
        $coordinators = $this->coordinators($request);

        return view('shifts.create', compact('coordinators'));
    }

    /**
     * Save a new shift, after checking for a clash.
     */
    public function store(Request $request): RedirectResponse
    {
        // A class coordinator always creates a shift for themselves, even if
        // someone tampers with the coordinator_id field.
        $this->forceOwnCoordinator($request);

        $validated = $this->validatedShift($request);

        // The same coordinator cannot be in two places at once.
        if ($this->hasClash($validated)) {
            return back()
                ->withErrors(['start_time' => 'This coordinator already has an overlapping shift on that date.'])
                ->withInput();
        }

        ShiftRoster::create($validated);

        return redirect()
            ->route('shifts.index')
            ->with('status_message', 'Shift added to the roster.');
    }

    /**
     * Show the form for rescheduling a shift (only your own, unless admin).
     */
    public function edit(Request $request, ShiftRoster $shift): View
    {
        $this->ensureCanManage($request, $shift);

        $coordinators = $this->coordinators($request);

        return view('shifts.edit', compact('shift', 'coordinators'));
    }

    /**
     * Save changes to an existing shift.
     */
    public function update(Request $request, ShiftRoster $shift): RedirectResponse
    {
        $this->ensureCanManage($request, $shift);
        $this->forceOwnCoordinator($request);

        $validated = $this->validatedShift($request);

        // Ignore this shift itself when looking for overlaps.
        if ($this->hasClash($validated, $shift)) {
            return back()
                ->withErrors(['start_time' => 'This coordinator already has an overlapping shift on that date.'])
                ->withInput();
        }

        $shift->update($validated);

        return redirect()
            ->route('shifts.index')
            ->with('status_message', 'Shift updated.');
    }

    /**
     * Remove a shift from the roster (only your own, unless admin).
     */
    public function destroy(Request $request, ShiftRoster $shift): RedirectResponse
    {
        $this->ensureCanManage($request, $shift);

        $shift->delete();

        return redirect()
            ->route('shifts.index')
            ->with('status_message', 'Shift removed from the roster.');
    }

    /**
     * Return the coordinators who already have an overlapping shift for the
     * chosen date and time. The Add/Edit form calls this to label each
     * coordinator Available or Busy. Nothing is stored; status always comes
     * from the shift_rosters table.
     */
    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $busy = $this->overlappingShifts(
            $validated['shift_date'],
            $validated['start_time'],
            $validated['end_time'],
            $validated['ignore'] ?? null
        )->pluck('coordinator_id')->unique()->values();

        return response()->json(['busy' => $busy]);
    }

    /**
     * Admins get the whole coordinator pool. A class coordinator only gets
     * themselves, so the dropdown never offers someone else's shift.
     */
    private function coordinators(Request $request)
    {
        return User::query()
            ->where('role', 'coordinator')
            ->when(
                ! $request->user()->hasRole('admin'),
                fn ($query) => $query->whereKey($request->user()->id)
            )
            ->orderBy('department')
            ->orderBy('id')
            ->get();
    }

    /**
     * Class coordinators may only manage shifts assigned to themselves.
     */
    private function ensureCanManage(Request $request, ShiftRoster $shift): void
    {
        $user = $request->user();

        if (! $user->hasRole('admin') && (int) $shift->coordinator_id !== (int) $user->id) {
            abort(403);
        }
    }

    /**
     * For a class coordinator, replace whatever coordinator_id was posted
     * with their own user id before validation.
     */
    private function forceOwnCoordinator(Request $request): void
    {
        if (! $request->user()->hasRole('admin')) {
            $request->merge(['coordinator_id' => $request->user()->id]);
        }
    }

    /**
     * Shared validation for adding and rescheduling a shift.
     *
     * @return array<string, mixed>
     */
    private function validatedShift(Request $request): array
    {
        return $request->validate([
            'coordinator_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'coordinator')),
            ],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'coordinator_id.exists' => 'Choose a user whose role is class coordinator.',
            'end_time.after' => 'The end time must be later than the start time.',
        ]);
    }

    /**
     * True when the chosen coordinator has a shift that overlaps this time.
     *
     * @param  array<string, mixed>  $validated
     */
    private function hasClash(array $validated, ?ShiftRoster $ignore = null): bool
    {
        return $this->overlappingShifts(
            $validated['shift_date'],
            $validated['start_time'],
            $validated['end_time'],
            $ignore?->id
        )
            ->where('coordinator_id', $validated['coordinator_id'])
            ->exists();
    }

    /**
     * Shifts on the same date whose time overlaps start..end.
     *
     * Two shifts clash when one starts before the other ends and ends after
     * the other starts. Comparing "09:00" strings works because every time
     * uses the same 24-hour HH:MM format.
     */
    private function overlappingShifts(string $date, string $start, string $end, ?int $ignoreId = null)
    {
        return ShiftRoster::query()
            ->whereDate('shift_date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId));
    }
}
