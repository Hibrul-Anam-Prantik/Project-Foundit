<?php

namespace Tests\Feature;

use App\Models\BanRecord;
use App\Models\FoundPost;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_view_update_and_delete_a_timed_ban(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->get(route('bans.create'))
            ->assertOk()
            ->assertSee($student->email);

        $this->actingAs($admin)
            ->post(route('bans.store'), [
                'user_id' => $student->id,
                'reason' => 'Repeated abusive report submissions.',
                'duration' => '7',
            ])
            ->assertRedirect(route('bans.index'));

        $ban = BanRecord::firstOrFail();
        $this->assertSame(7, $ban->duration_days);
        $this->assertTrue($ban->is_active);
        $this->assertSame($admin->id, $ban->created_by_id);

        $this->actingAs($admin)
            ->get(route('bans.index'))
            ->assertOk()
            ->assertSee($student->email)
            ->assertSee('7 days')
            ->assertSee('Active');

        $this->actingAs($admin)
            ->get(route('bans.edit', $ban))
            ->assertOk()
            ->assertSee('Update Ban Record');

        $this->actingAs($admin)
            ->put(route('bans.update', $ban), [
                'user_id' => $student->id,
                'reason' => 'Ban duration extended after review.',
                'duration' => '30',
            ])
            ->assertRedirect(route('bans.index'));

        $this->assertSame(30, $ban->fresh()->duration_days);
        $this->assertSame('Ban duration extended after review.', $ban->fresh()->reason);

        $this->actingAs($admin)
            ->put(route('bans.update', $ban), [
                'user_id' => $student->id,
                'reason' => 'Permanent ban after repeated abuse.',
                'duration' => 'permanent',
            ])
            ->assertRedirect(route('bans.index'));

        $this->assertNull($ban->fresh()->expires_at);
        $this->assertNull($ban->fresh()->duration_days);

        $this->actingAs($admin)
            ->delete(route('bans.destroy', $ban))
            ->assertRedirect(route('bans.index'));

        $this->assertDatabaseMissing('ban_records', ['id' => $ban->id]);
    }

    public function test_only_admins_can_manage_ban_records(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('bans.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('bans.store'), [])
            ->assertForbidden();
    }

    public function test_active_ban_blocks_lost_reports_and_found_posts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        BanRecord::create([
            'user_id' => $student->id,
            'created_by_id' => $admin->id,
            'reason' => 'Abusive submissions.',
            'duration_days' => 7,
            'starts_at' => now()->subMinute(),
            'expires_at' => now()->addDays(7),
        ]);

        foreach (['claims', 'found-items'] as $resource) {
            $this->actingAs($student)->get(route($resource.'.create'))->assertForbidden();
            $this->actingAs($student)->post(route($resource.'.store'), [])->assertForbidden();
        }

        $this->actingAs($student)
            ->get(route('lost-reports.create'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('lost-reports.store'), [
                'item_name' => 'Lost notebook',
                'category' => 'books',
                'description' => 'A notebook with a blue cover and several class notes.',
                'lost_date' => now()->subDay()->toDateString(),
                'location' => 'Library',
            ])
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('found-posts.create'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('found-posts.store'), [
                'item_name' => 'Found notebook',
                'category' => 'books',
                'description' => 'Found a notebook beside the library entrance.',
                'found_date' => now()->toDateString(),
                'location' => 'Library',
            ])
            ->assertForbidden();

        $this->assertSame(0, LostReport::count());
        $this->assertSame(0, FoundPost::count());
    }

    public function test_expired_ban_does_not_block_new_lost_report(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        BanRecord::create([
            'user_id' => $student->id,
            'created_by_id' => $admin->id,
            'reason' => 'Temporary ban that has expired.',
            'duration_days' => 1,
            'starts_at' => now()->subDays(3),
            'expires_at' => now()->subDays(2),
        ]);

        $this->actingAs($student)
            ->post(route('lost-reports.store'), [
                'item_name' => 'Lost notebook',
                'category' => 'books',
                'description' => 'A notebook with a blue cover and several class notes.',
                'lost_date' => now()->subDay()->toDateString(),
                'location' => 'Library',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('lost_reports', [
            'user_id' => $student->id,
            'item_name' => 'Lost notebook',
        ]);
    }
}
