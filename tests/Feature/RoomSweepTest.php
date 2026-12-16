<?php

namespace Tests\Feature;

use App\Models\FoundItem;
use App\Models\RoomSweep;
use App\Models\TransferManifest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomSweepTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_create_view_and_update_room_sweep_inventory(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->get(route('sweeps.create'))
            ->assertOk()
            ->assertSee('Log Room Sweep');

        $this->actingAs($coordinator)
            ->post(route('sweeps.store'), [
                'class_name' => 'CS 4B',
                'room_name' => 'UB2-401',
                'swept_at' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
                'notes' => 'Items left after class.',
                'found_items' => [
                    ['item_name' => 'Blue water bottle', 'category' => 'Accessories', 'description' => 'Blue steel bottle'],
                    ['item_name' => 'USB drive', 'category' => 'Electronics'],
                ],
            ])
            ->assertRedirect();

        $sweep = RoomSweep::with('foundItems')->firstOrFail();
        $this->assertSame($coordinator->id, $sweep->coordinator_id);
        $this->assertCount(2, $sweep->foundItems);
        $this->assertSame(FoundItem::STATUS_IN_CLASS, $sweep->foundItems[0]->status);

        $this->actingAs($coordinator)
            ->get(route('sweeps.index'))
            ->assertOk()
            ->assertSee('CS 4B')
            ->assertSee('2 item(s)');

        $this->actingAs($coordinator)
            ->get(route('sweeps.show', $sweep))
            ->assertOk()
            ->assertSee('Blue water bottle')
            ->assertSee('USB drive');

        $this->actingAs($coordinator)
            ->get(route('sweeps.edit', $sweep))
            ->assertOk()
            ->assertSee('Update Room Sweep');

        $this->actingAs($coordinator)
            ->put(route('sweeps.update', $sweep), [
                'class_name' => 'CS 4C',
                'room_name' => 'UB2-402',
                'swept_at' => now()->subMinutes(5)->format('Y-m-d H:i:s'),
                'found_items' => [
                    ['id' => $sweep->foundItems[0]->id, 'item_name' => 'Blue water bottle - updated'],
                    ['item_name' => 'Notebook', 'category' => 'Books'],
                ],
            ])
            ->assertRedirect(route('sweeps.edit', $sweep));

        $this->assertDatabaseHas('room_sweeps', ['id' => $sweep->id, 'class_name' => 'CS 4C']);
        $this->assertDatabaseHas('found_items', ['id' => $sweep->foundItems[0]->id, 'item_name' => 'Blue water bottle - updated']);
        $this->assertDatabaseMissing('found_items', ['id' => $sweep->foundItems[1]->id]);
        $this->assertDatabaseHas('found_items', ['room_sweep_id' => $sweep->id, 'item_name' => 'Notebook']);
    }

    public function test_sweeps_are_private_to_the_coordinator_and_students_cannot_access_them(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $otherCoordinator = User::factory()->create(['role' => 'coordinator']);
        $student = User::factory()->create(['role' => 'student']);
        $sweep = RoomSweep::create([
            'coordinator_id' => $coordinator->id,
            'class_name' => 'CS 4B',
            'room_name' => 'UB2-401',
            'swept_at' => now(),
        ]);

        $this->actingAs($otherCoordinator)->get(route('sweeps.show', $sweep))->assertForbidden();
        $this->actingAs($student)->get(route('sweeps.index'))->assertForbidden();
    }

    public function test_coordinator_cannot_transfer_another_coordinators_class_inventory(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $anotherCoordinator = User::factory()->create(['role' => 'coordinator']);
        $sweep = RoomSweep::create([
            'coordinator_id' => $anotherCoordinator->id,
            'class_name' => 'CS 4B',
            'room_name' => 'UB2-401',
            'swept_at' => now(),
        ]);
        $foundItem = $sweep->foundItems()->create(['item_name' => 'Blue water bottle']);

        $this->actingAs($coordinator)
            ->post(route('transfer-manifests.store'), [
                'class_name' => 'CS 4B',
                'found_item_ids' => [$foundItem->id],
            ])
            ->assertSessionHasErrors('found_item_ids');

        $this->assertDatabaseMissing('transfer_manifests', ['class_name' => 'CS 4B']);
    }

    public function test_sweep_inventory_stays_in_class_until_security_receives_its_transfer_manifest(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $security = User::factory()->create(['role' => 'security']);
        $sweep = RoomSweep::create([
            'coordinator_id' => $coordinator->id,
            'class_name' => 'CS 4B',
            'room_name' => 'UB2-401',
            'swept_at' => now(),
        ]);
        $foundItem = $sweep->foundItems()->create([
            'item_name' => 'Blue water bottle',
            'category' => 'Accessories',
        ]);

        $this->actingAs($coordinator)
            ->post(route('transfer-manifests.store'), [
                'class_name' => 'CS 4B',
                'found_item_ids' => [$foundItem->id],
                'send' => '1',
            ])
            ->assertRedirect();

        $manifest = TransferManifest::firstOrFail();
        $this->assertSame(FoundItem::STATUS_IN_CLASS, $foundItem->fresh()->status);
        $this->assertDatabaseHas('transfer_manifest_items', [
            'transfer_manifest_id' => $manifest->id,
            'found_item_id' => $foundItem->id,
        ]);

        $this->actingAs($security)
            ->patch(route('transfer-manifests.receive', $manifest))
            ->assertRedirect();

        $this->assertSame(FoundItem::STATUS_TRANSFERRED, $foundItem->fresh()->status);
        $this->assertNotNull($foundItem->fresh()->transferred_at);

        $this->actingAs($coordinator)
            ->put(route('sweeps.update', $sweep), [
                'class_name' => 'CS 4B',
                'room_name' => 'UB2-401',
                'swept_at' => now()->format('Y-m-d H:i:s'),
                'found_items' => [[
                    'id' => $foundItem->id,
                    'item_name' => 'Blue water bottle',
                    'category' => 'Accessories',
                ]],
            ])
            ->assertRedirect(route('sweeps.edit', $sweep));

        $this->assertSame(FoundItem::STATUS_TRANSFERRED, $foundItem->fresh()->status);
    }
}
