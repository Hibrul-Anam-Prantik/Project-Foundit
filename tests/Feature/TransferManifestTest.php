<?php

namespace Tests\Feature;

use App\Models\LostReport;
use App\Models\TransferManifest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_create_submit_view_update_and_delete_a_manifest(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $student = User::factory()->create(['role' => 'student']);
        $item = LostReport::factory()->create(['user_id' => $student->id]);

        $create = $this->actingAs($coordinator)->post(route('transfer-manifests.store'), [
            'class_name' => 'CS 4B',
            'security_desk' => 'Main Security Desk',
            'notes' => 'Transfer after morning class.',
            'item_ids' => [$item->id],
            'send' => '1',
        ]);

        $manifest = TransferManifest::firstOrFail();
        $create->assertRedirect(route('transfer-manifests.show', $manifest));
        $this->assertSame(TransferManifest::STATUS_SUBMITTED, $manifest->status);
        $this->assertSame($coordinator->id, $manifest->coordinator_id);
        $this->assertDatabaseHas('transfer_manifest_items', [
            'transfer_manifest_id' => $manifest->id,
            'lost_report_id' => $item->id,
            'item_name' => $item->item_name,
        ]);

        $this->actingAs($coordinator)
            ->get(route('transfer-manifests.show', $manifest))
            ->assertOk()
            ->assertSee($manifest->manifest_number)
            ->assertSee('CS 4B');

        $this->actingAs($coordinator)
            ->put(route('transfer-manifests.update', $manifest), [
                'class_name' => 'CS 4C',
                'security_desk' => 'North Desk',
                'notes' => 'Updated notes',
                'item_ids' => [$item->id],
            ])
            ->assertRedirect();

        $this->assertSame('CS 4C', $manifest->fresh()->class_name);

        $this->actingAs($coordinator)
            ->delete(route('transfer-manifests.destroy', $manifest))
            ->assertRedirect(route('transfer-manifests.index'));
        $this->assertDatabaseMissing('transfer_manifests', ['id' => $manifest->id]);
    }

    public function test_security_can_receive_and_confirm_custody(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $security = User::factory()->create(['role' => 'security']);
        $manifest = TransferManifest::factory()->create([
            'coordinator_id' => $coordinator->id,
            'status' => TransferManifest::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->actingAs($security)
            ->patch(route('transfer-manifests.receive', $manifest))
            ->assertRedirect();
        $this->assertSame(TransferManifest::STATUS_RECEIVED, $manifest->fresh()->status);
        $this->assertNotNull($manifest->fresh()->received_at);

        $this->actingAs($security)
            ->patch(route('transfer-manifests.confirm-custody', $manifest))
            ->assertRedirect();

        $confirmed = $manifest->fresh();
        $this->assertSame(TransferManifest::STATUS_CONFIRMED, $confirmed->status);
        $this->assertSame($security->id, $confirmed->security_staff_id);
        $this->assertNotNull($confirmed->custody_confirmed_at);
    }

    public function test_coordinator_can_edit_and_delete_a_confirmed_manifest(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $security = User::factory()->create(['role' => 'security']);
        $student = User::factory()->create(['role' => 'student']);
        $item = LostReport::factory()->create(['user_id' => $student->id]);
        $manifest = TransferManifest::factory()->create([
            'coordinator_id' => $coordinator->id,
            'security_staff_id' => $security->id,
            'status' => TransferManifest::STATUS_CONFIRMED,
            'submitted_at' => now()->subHour(),
            'received_at' => now()->subMinutes(30),
            'custody_confirmed_at' => now(),
        ]);
        $manifest->items()->create([
            'item_name' => 'Old item',
            'quantity' => 1,
        ]);

        $this->actingAs($coordinator)
            ->get(route('transfer-manifests.index'))
            ->assertOk()
            ->assertSee(route('transfer-manifests.edit', $manifest))
            ->assertSee(route('transfer-manifests.destroy', $manifest));

        $this->actingAs($coordinator)
            ->put(route('transfer-manifests.update', $manifest), [
                'class_name' => 'Updated class',
                'item_ids' => [$item->id],
            ])
            ->assertRedirect();

        $updated = $manifest->fresh();
        $this->assertSame('Updated class', $updated->class_name);
        $this->assertSame(TransferManifest::STATUS_DRAFT, $updated->status);
        $this->assertNull($updated->security_staff_id);
        $this->assertNull($updated->custody_confirmed_at);

        $this->actingAs($coordinator)
            ->delete(route('transfer-manifests.destroy', $manifest))
            ->assertRedirect(route('transfer-manifests.index'));
        $this->assertDatabaseMissing('transfer_manifests', ['id' => $manifest->id]);
    }

    public function test_students_cannot_create_or_confirm_manifests(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $manifest = TransferManifest::factory()->create();

        $this->actingAs($student)
            ->get(route('transfer-manifests.create'))
            ->assertForbidden();
        $this->actingAs($student)
            ->patch(route('transfer-manifests.confirm-custody', $manifest))
            ->assertForbidden();
    }
}
