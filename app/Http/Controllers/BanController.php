<?php

namespace App\Http\Controllers;

use App\Models\BanRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BanController extends Controller
{
    public function index(): View
    {
        $bans = BanRecord::query()
            ->with(['user', 'createdBy'])
            ->latest()
            ->paginate(15);

        return view('bans.index', compact('bans'));
    }

    public function create(): View
    {
        return view('bans.create', [
            'users' => User::query()->where('role', '!=', 'admin')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        $ban = DB::transaction(function () use ($request, $validated) {
            User::query()->whereKey($validated['user_id'])->lockForUpdate()->firstOrFail();
            $this->ensureNoOtherActiveBan((int) $validated['user_id']);

            return BanRecord::create([
                'user_id' => $validated['user_id'],
                'created_by_id' => $request->user()->id,
                'reason' => $validated['reason'],
                ...$this->durationFields($validated['duration']),
            ]);
        });

        return redirect()->route('bans.index')
            ->with('status_message', "Ban created for {$ban->user->name}.");
    }

    public function edit(BanRecord $ban): View
    {
        return view('bans.edit', [
            'ban' => $ban->load('user'),
            'users' => User::query()
                ->where('role', '!=', 'admin')
                ->orWhere('id', $ban->user_id)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, BanRecord $ban): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($validated, $ban) {
            User::query()->whereKey($validated['user_id'])->lockForUpdate()->firstOrFail();
            $this->ensureNoOtherActiveBan((int) $validated['user_id'], $ban->id);

            $ban->update([
                'user_id' => $validated['user_id'],
                'reason' => $validated['reason'],
                ...$this->durationFields($validated['duration']),
            ]);
        });

        return redirect()->route('bans.index')
            ->with('status_message', 'Ban record updated.');
    }

    public function destroy(BanRecord $ban): RedirectResponse
    {
        $ban->delete();

        return redirect()->route('bans.index')
            ->with('status_message', 'Ban removed. The user may submit reports again if no other active ban exists.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', '!=', 'admin')),
            ],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'duration' => ['required', Rule::in(array_map('strval', array_keys(BanRecord::DURATIONS)))],
        ]);
    }

    /**
     * @return array{starts_at: Carbon, expires_at: Carbon|null, duration_days: int|null}
     */
    private function durationFields(string $duration): array
    {
        $startsAt = now();
        $days = $duration === 'permanent' ? null : (int) $duration;

        return [
            'starts_at' => $startsAt,
            'expires_at' => $days === null ? null : $startsAt->copy()->addDays($days),
            'duration_days' => $days,
        ];
    }

    private function ensureNoOtherActiveBan(int $userId, ?int $exceptBanId = null): void
    {
        $query = BanRecord::query()->where('user_id', $userId)->active();
        if ($exceptBanId !== null) {
            $query->where('id', '!=', $exceptBanId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'user_id' => 'This user already has an active ban. Update or remove that ban instead.',
            ]);
        }
    }
}
