<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\LostReport;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class R13LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_campus_locations(): void
    {
        $this->get(route('locations.index'))->assertRedirect(route('login'));
    }

    public function test_only_admins_can_manage_campus_locations(): void
    {
        foreach (['student', 'security', 'coordinator'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('locations.index'))
                ->assertForbidden();
        }

        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->post(route('locations.rooms.store'), [
                'floor' => 2,
                'room_number' => '999',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_see_buildings_and_their_rooms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $building = Building::where('name', 'Main Campus')->firstOrFail();

        Room::factory()->create([
            'building_id' => $building->id,
            'floor' => 8,
            'room_number' => '08A-10C',
        ]);

        $this->actingAs($admin)
            ->get(route('locations.index'))
            ->assertOk()
            ->assertSee('Main Campus')
            ->assertSee('08A-10C')
            ->assertSee('1 room')
            ->assertSee('Add Location')
            ->assertDontSee('Add Building')
            ->assertDontSee('Edit / Rooms');
    }

    public function test_admin_can_add_update_and_delete_a_room(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $building = Building::factory()->create();

        $this->actingAs($admin)
            ->post(route('locations.rooms.store'), [
                'building_id' => $building->id,
                'floor' => 2,
                'room_number' => '204',
            ])
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('rooms', [
            'building_id' => $building->id,
            'floor' => 2,
            'room_number' => '204',
        ]);

        $room = Room::where('building_id', $building->id)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('locations.rooms.update', [$building, $room]), [
                'floor' => 3,
                'room_number' => '305',
            ])
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'floor' => 3,
            'room_number' => '305',
        ]);

        $this->actingAs($admin)
            ->delete(route('locations.rooms.destroy', [$building, $room]))
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    public function test_add_room_page_lists_buildings_and_starts_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Building::where('name', 'Main Campus')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('locations.rooms.create'));

        $response->assertOk();
        $response->assertSee('Main Campus');
        $response->assertSee('name="building_id"', false);
        $response->assertSee('name="floor"', false);
    }

    public function test_adding_a_room_requires_an_existing_building(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('locations.rooms.store'), [
                'building_id' => 9999,
                'floor' => 2,
                'room_number' => '204',
            ])
            ->assertSessionHasErrors('building_id');
    }

    public function test_room_numbers_are_unique_only_inside_their_building(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buildingA = Building::factory()->create();
        $buildingB = Building::factory()->create();

        Room::factory()->create([
            'building_id' => $buildingA->id,
            'room_number' => '204',
        ]);

        // Same number in the same building is rejected.
        $this->actingAs($admin)
            ->post(route('locations.rooms.store'), [
                'building_id' => $buildingA->id,
                'floor' => 2,
                'room_number' => '204',
            ])
            ->assertSessionHasErrors('room_number');

        // The same number in another building is fine.
        $this->actingAs($admin)
            ->post(route('locations.rooms.store'), [
                'building_id' => $buildingB->id,
                'floor' => 2,
                'room_number' => '204',
            ])
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('rooms', [
            'building_id' => $buildingB->id,
            'room_number' => '204',
        ]);
    }

    public function test_a_room_cannot_be_managed_through_another_building(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buildingA = Building::factory()->create();
        $buildingB = Building::factory()->create();

        $room = Room::factory()->create(['building_id' => $buildingA->id]);

        $this->actingAs($admin)
            ->put(route('locations.rooms.update', [$buildingB, $room]), [
                'floor' => 1,
                'room_number' => '999',
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('locations.rooms.destroy', [$buildingB, $room]))
            ->assertNotFound();
    }

    public function test_locations_are_used_as_lost_report_suggestions(): void
    {
        $building = Building::where('name', 'Main Campus')->firstOrFail();

        Room::factory()->create([
            'building_id' => $building->id,
            'floor' => 8,
            'room_number' => '08A-10C',
        ]);

        $this->assertContains('Main Campus - 08A-10C', \App\Models\FoundItem::availableLocations());
        $this->assertContains(
            'Main Campus - 08A-10C',
            LostReport::availableLocations()
        );
    }
}
