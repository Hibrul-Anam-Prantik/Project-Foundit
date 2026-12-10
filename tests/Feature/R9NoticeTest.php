<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class R9NoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_the_notice_board(): void
    {
        $this->get(route('notices.index'))->assertRedirect(route('login'));
    }

    public function test_students_can_read_the_board_but_cannot_manage_notices(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $notice = Notice::factory()->create(['title' => 'Campus closed tomorrow']);

        $this->actingAs($student)
            ->get(route('notices.index'))
            ->assertOk()
            ->assertSee('Campus closed tomorrow')
            ->assertDontSee('Post Notice');

        // Management routes are guarded by role:security,admin.
        $this->actingAs($student)->get(route('notices.create'))->assertForbidden();
        $this->actingAs($student)->post(route('notices.store'), [])->assertForbidden();
        $this->actingAs($student)->get(route('notices.edit', $notice))->assertForbidden();
        $this->actingAs($student)->put(route('notices.update', $notice), [])->assertForbidden();
        $this->actingAs($student)->delete(route('notices.destroy', $notice))->assertForbidden();
        $this->actingAs($student)->patch(route('notices.pin', $notice))->assertForbidden();
    }

    public function test_security_can_publish_a_pinned_notice(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        // The create form must render for a security user.
        $this->actingAs($security)
            ->get(route('notices.create'))
            ->assertOk()
            ->assertSee('Post a Notice');

        $response = $this->actingAs($security)->post(route('notices.store'), [
            'title' => 'Water outage in Main Campus',
            'body' => 'Water will be shut off in Main Campus from 2pm to 5pm today.',
            'is_pinned' => '1',
        ]);

        $notice = Notice::firstOrFail();

        $response->assertRedirect(route('notices.index'));
        $this->assertSame($security->id, $notice->posted_by_id);
        $this->assertTrue($notice->is_pinned);
        $this->assertNotNull($notice->posted_at);
        $this->assertDatabaseHas('notices', ['title' => 'Water outage in Main Campus']);

        // The edit form must also render for a security user.
        $this->actingAs($security)
            ->get(route('notices.edit', $notice))
            ->assertOk()
            ->assertSee('Water outage in Main Campus');
    }

    public function test_security_can_pin_unpin_update_and_delete_a_notice(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $notice = Notice::factory()->create(['is_pinned' => false]);

        // Pin, then unpin.
        $this->actingAs($security)->patch(route('notices.pin', $notice))->assertRedirect();
        $this->assertTrue($notice->fresh()->is_pinned);

        $this->actingAs($security)->patch(route('notices.pin', $notice))->assertRedirect();
        $this->assertFalse($notice->fresh()->is_pinned);

        // Update.
        $this->actingAs($security)
            ->put(route('notices.update', $notice), [
                'title' => 'Updated notice title',
                'body' => 'An updated body that is long enough to pass validation.',
            ])
            ->assertRedirect(route('notices.index'));

        $this->assertDatabaseHas('notices', [
            'id' => $notice->id,
            'title' => 'Updated notice title',
            'is_pinned' => false,
        ]);

        // Delete.
        $this->actingAs($security)
            ->delete(route('notices.destroy', $notice))
            ->assertRedirect(route('notices.index'));

        $this->assertDatabaseMissing('notices', ['id' => $notice->id]);
    }

    public function test_pinned_notices_are_listed_before_normal_notices(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        Notice::factory()->create([
            'title' => 'Normal notice',
            'is_pinned' => false,
            'posted_at' => now(),
        ]);
        Notice::factory()->create([
            'title' => 'Urgent pinned notice',
            'is_pinned' => true,
            'posted_at' => now()->subDay(),
        ]);

        $this->actingAs($security)
            ->get(route('notices.index'))
            ->assertOk()
            ->assertSee('Post Notice')
            ->assertSeeInOrder(['Urgent pinned notice', 'Normal notice']);
    }

    public function test_a_notice_requires_a_title_and_body(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $this->actingAs($security)
            ->post(route('notices.store'), ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']);
    }
}
