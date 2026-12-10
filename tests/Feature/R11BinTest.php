<?php

namespace Tests\Feature;

use App\Models\BinItem;
use App\Models\StorageBin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class R11BinTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_storage_bins(): void
    {
        $this->get(route('bins.index'))->assertRedirect(route('login'));
    }

    public function test_only_security_and_admin_can_manage_storage_bins(): void
    {
        foreach (['student', 'coordinator'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('bins.index'))
                ->assertForbidden();
        }

        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->post(route('bins.store'), [
                'code' => 'BIN-99',
                'capacity' => 5,
            ])
            ->assertForbidden();
    }

    public function test_security_can_see_bins_and_how_full_they_are(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $bin = StorageBin::factory()->create([
            'code' => 'BIN-01',
            'capacity' => 4,
            'note' => 'Main desk - electronics',
        ]);

        BinItem::factory()->create([
            'storage_bin_id' => $bin->id,
            'item_name' => 'Black umbrella',
        ]);

        $this->actingAs($security)
            ->get(route('bins.index'))
            ->assertOk()
            ->assertSee('BIN-01')
            ->assertSee('1 / 4 items')
            ->assertSee('3 slots')
            ->assertSee('Add Bin');

        $this->actingAs($security)
            ->get(route('bins.show', $bin))
            ->assertOk()
            ->assertSee('Black umbrella')
            ->assertSee('Add an Item');
    }

    public function test_security_can_create_update_and_delete_a_bin(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $this->actingAs($security)
            ->post(route('bins.store'), [
                'code' => 'BIN-77',
                'capacity' => 12,
                'note' => 'Overflow storage',
            ])
            ->assertRedirect(route('bins.index'));

        $this->assertDatabaseHas('storage_bins', [
            'code' => 'BIN-77',
            'capacity' => 12,
            'note' => 'Overflow storage',
        ]);

        $bin = StorageBin::where('code', 'BIN-77')->firstOrFail();

        $this->actingAs($security)
            ->put(route('bins.update', $bin), [
                'code' => 'BIN-78',
                'capacity' => 20,
                'note' => 'Overflow storage (renamed)',
            ])
            ->assertRedirect(route('bins.show', $bin));

        $this->assertDatabaseHas('storage_bins', [
            'id' => $bin->id,
            'code' => 'BIN-78',
            'capacity' => 20,
        ]);

        $this->actingAs($security)
            ->delete(route('bins.destroy', $bin))
            ->assertRedirect(route('bins.index'));

        $this->assertDatabaseMissing('storage_bins', ['id' => $bin->id]);
    }

    public function test_bin_code_must_be_unique_and_capacity_must_be_positive(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        StorageBin::factory()->create(['code' => 'BIN-01']);

        $this->actingAs($security)
            ->post(route('bins.store'), [
                'code' => 'BIN-01',
                'capacity' => 5,
            ])
            ->assertSessionHasErrors(['code']);

        $this->actingAs($security)
            ->post(route('bins.store'), [
                'code' => 'BIN-02',
                'capacity' => 0,
            ])
            ->assertSessionHasErrors(['capacity']);
    }

    public function test_capacity_cannot_be_reduced_below_the_stored_items(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $bin = StorageBin::factory()->create(['capacity' => 5]);

        BinItem::factory()->count(3)->create(['storage_bin_id' => $bin->id]);

        $this->actingAs($security)
            ->put(route('bins.update', $bin), [
                'code' => $bin->code,
                'capacity' => 2,
            ])
            ->assertSessionHasErrors(['capacity']);

        $this->assertDatabaseHas('storage_bins', [
            'id' => $bin->id,
            'capacity' => 5,
        ]);
    }

    public function test_security_can_add_and_remove_an_item(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $bin = StorageBin::factory()->create(['capacity' => 4]);

        $this->actingAs($security)
            ->post(route('bins.items.store', $bin), [
                'item_name' => 'Blue water bottle',
                'note' => 'Found in the library',
            ])
            ->assertRedirect(route('bins.show', $bin));

        $this->assertDatabaseHas('bin_items', [
            'storage_bin_id' => $bin->id,
            'item_name' => 'Blue water bottle',
        ]);

        $item = BinItem::where('storage_bin_id', $bin->id)->firstOrFail();

        $this->actingAs($security)
            ->delete(route('bins.items.destroy', [$bin, $item]))
            ->assertRedirect(route('bins.show', $bin));

        $this->assertDatabaseMissing('bin_items', ['id' => $item->id]);
    }

    public function test_a_full_bin_rejects_new_items(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $bin = StorageBin::factory()->create(['capacity' => 1]);

        BinItem::factory()->create(['storage_bin_id' => $bin->id]);

        $this->actingAs($security)
            ->post(route('bins.items.store', $bin), [
                'item_name' => 'One item too many',
            ])
            ->assertSessionHasErrors(['item_name']);

        $this->assertDatabaseCount('bin_items', 1);
    }

    public function test_deleting_a_bin_also_deletes_its_items(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $bin = StorageBin::factory()->create();

        $items = BinItem::factory()->count(2)->create(['storage_bin_id' => $bin->id]);

        $this->actingAs($security)
            ->delete(route('bins.destroy', $bin))
            ->assertRedirect(route('bins.index'));

        $this->assertDatabaseMissing('storage_bins', ['id' => $bin->id]);

        foreach ($items as $item) {
            $this->assertDatabaseMissing('bin_items', ['id' => $item->id]);
        }
    }

    public function test_an_item_cannot_be_removed_through_a_different_bin(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $binA = StorageBin::factory()->create();
        $binB = StorageBin::factory()->create();

        $item = BinItem::factory()->create(['storage_bin_id' => $binA->id]);

        $this->actingAs($security)
            ->delete(route('bins.items.destroy', [$binB, $item]))
            ->assertNotFound();

        $this->assertDatabaseHas('bin_items', ['id' => $item->id]);
    }
}
