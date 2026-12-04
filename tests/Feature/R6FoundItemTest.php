<?php

namespace Tests\Feature;

use App\Models\FoundItem;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class R6FoundItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_found_items(): void
    {
        $this->get(route('found-items.index'))->assertRedirect(route('login'));
        $this->post(route('found-items.store'), [])->assertRedirect(route('login'));
    }

    public function test_coordinator_cannot_create_found_items_via_r6_routes(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->get(route('found-items.index'))
            ->assertForbidden();
    }

    public function test_student_can_register_found_item_with_photo_and_linked_lost_report(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'student']);
        $lostReport = LostReport::factory()->create();
        $photo = UploadedFile::fake()->image('watch.jpg', 400, 400);

        $response = $this->actingAs($student)->post(route('found-items.store'), [
            'item_name' => 'Silver Casio Watch',
            'category' => 'accessories',
            'item_condition' => 'good',
            'description' => 'Found on a desk near the window in UB2 room 302.',
            'found_date' => now()->toDateString(),
            'location' => 'UB2 Building',
            'lost_report_id' => $lostReport->id,
            'photo' => $photo,
        ]);

        $item = FoundItem::firstOrFail();

        $response->assertRedirect(route('found-items.show', $item));
        $this->assertSame($student->id, $item->reporter_id);
        $this->assertSame(FoundItem::STATUS_AVAILABLE, $item->status);
        $this->assertSame($lostReport->id, $item->lost_report_id);
        Storage::disk('public')->assertExists($item->photo_path);
    }

    public function test_student_cannot_edit_or_delete_another_users_found_item_but_security_can(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $security = User::factory()->create(['role' => 'security']);

        $item = FoundItem::factory()->create(['reporter_id' => $owner->id]);

        $this->actingAs($otherStudent)->get(route('found-items.edit', $item))->assertForbidden();
        $this->actingAs($otherStudent)->delete(route('found-items.destroy', $item))->assertForbidden();

        $this->actingAs($security)
            ->put(route('found-items.update', $item), [
                'item_name' => 'Verified Watch',
                'category' => 'accessories',
                'item_condition' => 'good',
                'description' => 'Updated by security desk after intake inspection.',
                'found_date' => now()->toDateString(),
                'location' => 'Security Desk',
                'status' => FoundItem::STATUS_AVAILABLE,
            ])
            ->assertRedirect(route('found-items.show', $item));

        $this->assertDatabaseHas('found_items', [
            'id' => $item->id,
            'item_name' => 'Verified Watch',
        ]);
    }

    public function test_deleting_found_item_removes_stored_photo(): void
    {
        Storage::fake('public');
        $security = User::factory()->create(['role' => 'security']);
        $storedPath = UploadedFile::fake()->image('keys.png')->store('found-items', 'public');

        $item = FoundItem::factory()->create([
            'reporter_id' => $security->id,
            'photo_path' => $storedPath,
        ]);

        $this->actingAs($security)
            ->delete(route('found-items.destroy', $item))
            ->assertRedirect(route('found-items.index'));

        $this->assertDatabaseMissing('found_items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($storedPath);
    }
}
