<?php

namespace Tests\Feature;

use App\Models\DepartmentAsset;
use App\Models\DepartmentAssetMatch;
use App\Models\FoundPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentAssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_register_view_update_and_flag_department_property(): void
    {
        $coordinator = User::factory()->create([
            'role' => 'coordinator',
            'department' => 'CSE',
        ]);

        $this->actingAs($coordinator)
            ->post(route('department-assets.store'), [
                'item_name' => 'Lecture Room Projector',
                'category' => 'electronics',
                'asset_tag' => 'CSE-PROJ-01',
                'description' => 'Projector assigned to the lecture room.',
                'location' => 'UB2-401',
            ])
            ->assertRedirect();

        $asset = DepartmentAsset::firstOrFail();
        $this->assertSame('CSE', $asset->department);
        $this->assertSame(DepartmentAsset::STATUS_REGISTERED, $asset->status);

        $this->actingAs($coordinator)
            ->get(route('department-assets.create'))
            ->assertOk()
            ->assertSee('Register University Property');

        $this->actingAs($coordinator)
            ->get(route('department-assets.show', $asset))
            ->assertOk()
            ->assertSee('Lecture Room Projector');

        $this->actingAs($coordinator)
            ->get(route('department-assets.edit', $asset))
            ->assertOk()
            ->assertSee('Update University Property');

        $this->actingAs($coordinator)
            ->put(route('department-assets.update', $asset), [
                'item_name' => 'Updated Projector',
                'category' => 'electronics',
                'asset_tag' => 'CSE-PROJ-01',
                'description' => 'Updated details.',
                'location' => 'UB2-402',
                'status' => DepartmentAsset::STATUS_REGISTERED,
            ])
            ->assertRedirect(route('department-assets.show', $asset));

        $this->actingAs($coordinator)
            ->patch(route('department-assets.flag-missing', $asset))
            ->assertRedirect();

        $this->assertDatabaseHas('department_assets', [
            'id' => $asset->id,
            'item_name' => 'Updated Projector',
            'department' => 'CSE',
            'status' => DepartmentAsset::STATUS_MISSING,
        ]);
    }

    public function test_coordinator_without_a_department_can_choose_it_when_registering_the_first_asset(): void
    {
        $coordinator = User::factory()->create([
            'role' => 'coordinator',
            'department' => null,
        ]);

        $this->actingAs($coordinator)
            ->get(route('department-assets.index'))
            ->assertOk()
            ->assertSee('Register the First Asset');

        $this->actingAs($coordinator)
            ->get(route('department-assets.create'))
            ->assertOk()
            ->assertSee('Enter the university asset name');

        $this->actingAs($coordinator)
            ->post(route('department-assets.store'), [
                'department' => 'CSE',
                'item_name' => 'Department Laptop',
                'category' => 'electronics',
            ])
            ->assertRedirect();

        $this->assertSame('CSE', $coordinator->fresh()->department);
        $this->assertDatabaseHas('department_assets', [
            'department' => 'CSE',
            'item_name' => 'Department Laptop',
        ]);
    }

    public function test_coordinators_cannot_access_another_departments_assets_or_students_property_routes(): void
    {
        $cseCoordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $eeeCoordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'EEE']);
        $student = User::factory()->create(['role' => 'student']);
        $asset = DepartmentAsset::create([
            'registered_by_id' => $cseCoordinator->id,
            'department' => 'CSE',
            'item_name' => 'Lab Meter',
            'category' => 'electronics',
            'status' => DepartmentAsset::STATUS_MISSING,
        ]);

        $this->actingAs($eeeCoordinator)
            ->get(route('department-assets.show', $asset))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('department-assets.index'))
            ->assertForbidden();
    }

    public function test_matching_found_post_alerts_departments_with_missing_asset_and_not_student_claim_flow(): void
    {
        $cseCoordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $eeeCoordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'EEE']);
        $student = User::factory()->create(['role' => 'student']);

        $missingCseAsset = DepartmentAsset::create([
            'registered_by_id' => $cseCoordinator->id,
            'department' => 'CSE',
            'item_name' => 'Lecture Room Projector',
            'category' => 'electronics',
            'status' => DepartmentAsset::STATUS_MISSING,
        ]);
        DepartmentAsset::create([
            'registered_by_id' => $eeeCoordinator->id,
            'department' => 'EEE',
            'item_name' => 'lecture room projector',
            'category' => 'electronics',
            'status' => DepartmentAsset::STATUS_MISSING,
        ]);
        DepartmentAsset::create([
            'registered_by_id' => $cseCoordinator->id,
            'department' => 'CSE',
            'item_name' => 'Lecture Room Projector',
            'category' => 'electronics',
            'status' => DepartmentAsset::STATUS_REGISTERED,
        ]);

        $this->actingAs($student)
            ->post(route('found-posts.store'), [
                'item_name' => '  LECTURE ROOM PROJECTOR ',
                'category' => 'electronics',
                'description' => 'Found near a classroom entrance.',
                'found_date' => now()->toDateString(),
                'location' => 'UB2-401',
            ])
            ->assertRedirect();

        $post = FoundPost::firstOrFail();
        $this->assertSame(FoundPost::STATUS_DEPARTMENT_ALERTED, $post->status);
        $this->assertSame(2, DepartmentAssetMatch::where('found_post_id', $post->id)->count());

        $this->actingAs($student)
            ->get(route('found-posts.index'))
            ->assertOk()
            ->assertSee('LECTURE ROOM PROJECTOR');

        $this->actingAs($student)
            ->get(route('found-posts.create'))
            ->assertOk()
            ->assertSee('Post a Found Item');

        $this->actingAs($student)
            ->get(route('found-posts.show', $post))
            ->assertOk()
            ->assertSee('A department has been alerted')
            ->assertDontSee('Submit Claim');

        $this->actingAs($cseCoordinator)
            ->get(route('department-assets.index'))
            ->assertOk()
            ->assertSee('Found item alerts')
            ->assertSee('LECTURE ROOM PROJECTOR');

        $this->actingAs($eeeCoordinator)
            ->get(route('department-assets.index'))
            ->assertOk()
            ->assertSee('Found item alerts');

        $this->assertSame(DepartmentAsset::STATUS_MISSING, $missingCseAsset->fresh()->status);
    }
}
