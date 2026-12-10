<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * R13: Campus Locations.
 *
 * Admins maintain the rooms inside the campus buildings. Buildings themselves
 * come from the demo seeder; there is no building CRUD screen. The room records
 * are what R1 can read to offer real location choices on lost item reports.
 * Access is limited to admins by the `role:admin` middleware in the route file.
 */
class LocationController extends Controller
{
    /**
     * Show every building with its rooms and a few summary numbers.
     */
    public function index(): View
    {
        $buildings = Building::query()
            ->with(['rooms' => fn ($query) => $query->orderBy('floor')->orderBy('room_number')])
            ->withCount('rooms')
            ->orderBy('name')
            ->get();

        $counts = [
            'buildings' => $buildings->count(),
            'rooms' => $buildings->sum('rooms_count'),
            // The campus has a small number of floors, so counting them in PHP
            // keeps the query simple and easy to explain.
            'floors' => Room::query()->pluck('floor')->unique()->count(),
        ];

        return view('locations.index', compact('buildings', 'counts'));
    }

    /**
     * Show the form for adding a room from the Locations page.
     */
    public function createRoom(): View
    {
        // The form asks which building the room belongs to, so the admin does
        // not have to open a building first.
        $buildings = Building::orderBy('name')->get();

        return view('locations.rooms.create', compact('buildings'));
    }

    /**
     * Add a room to the building chosen on the add-room form.
     */
    public function storeRoom(Request $request): RedirectResponse
    {
        $request->validate([
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
        ]);

        $building = Building::findOrFail($request->input('building_id'));

        $building->rooms()->create($this->validatedRoom($request, $building));

        return redirect()
            ->route('locations.index')
            ->with('status_message', 'Room added to '.$building->name.'.');
    }

    /**
     * Show the form for editing one room.
     */
    public function editRoom(Building $building, Room $room): View
    {
        $this->ensureRoomBelongsToBuilding($building, $room);

        return view('locations.rooms.edit', compact('building', 'room'));
    }

    /**
     * Save changes to one room.
     */
    public function updateRoom(Request $request, Building $building, Room $room): RedirectResponse
    {
        $this->ensureRoomBelongsToBuilding($building, $room);

        $room->update($this->validatedRoom($request, $building, $room));

        return redirect()
            ->route('locations.index')
            ->with('status_message', 'Room updated.');
    }

    /**
     * Delete one room.
     */
    public function destroyRoom(Building $building, Room $room): RedirectResponse
    {
        $this->ensureRoomBelongsToBuilding($building, $room);

        $room->delete();

        return redirect()
            ->route('locations.index')
            ->with('status_message', 'Room deleted.');
    }

    /**
     * Shared validation for adding and editing a room.
     *
     * @return array<string, mixed>
     */
    private function validatedRoom(Request $request, Building $building, ?Room $room = null): array
    {
        // Room numbers only have to be unique inside their own building.
        $roomNumberRule = Rule::unique('rooms', 'room_number')
            ->where(fn ($query) => $query->where('building_id', $building->id));

        if ($room) {
            $roomNumberRule->ignore($room->id);
        }

        return $request->validate([
            'floor' => ['required', 'integer', 'min:0', 'max:50'],
            'room_number' => ['required', 'string', 'max:50', $roomNumberRule],
        ]);
    }

    /**
     * Stop a room in building A from being edited through building B's URL.
     */
    private function ensureRoomBelongsToBuilding(Building $building, Room $room): void
    {
        abort_unless((int) $room->building_id === (int) $building->id, 404);
    }
}
