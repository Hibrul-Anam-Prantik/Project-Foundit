<?php

namespace Tests\Feature;

use App\Models\BountyPledge;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class R10BountyPledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_bounty_board(): void
    {
        $this->get(route('bounties.index'))->assertRedirect(route('login'));
        $this->post(route('bounties.store'), [])->assertRedirect(route('login'));
    }

    public function test_student_can_pledge_reward_for_own_lost_report(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $report = LostReport::factory()->create(['user_id' => $student->id]);

        $response = $this->actingAs($student)->post(route('bounties.store'), [
            'lost_report_id' => $report->id,
            'amount' => 1000,
            'message' => 'Contains thesis files, thank you!',
        ]);

        $pledge = BountyPledge::firstOrFail();

        $response->assertRedirect(route('bounties.show', $pledge));
        $this->assertSame($student->id, $pledge->user_id);
        $this->assertSame($report->id, $pledge->lost_report_id);
        $this->assertSame(BountyPledge::STATUS_ACTIVE, $pledge->status);
    }

    public function test_student_cannot_pledge_for_another_students_lost_report(): void
    {
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);
        $reportB = LostReport::factory()->create(['user_id' => $studentB->id]);

        $this->actingAs($studentA)
            ->post(route('bounties.store'), [
                'lost_report_id' => $reportB->id,
                'amount' => 500,
            ])
            ->assertSessionHasErrors('lost_report_id');
    }

    public function test_student_can_update_withdraw_and_delete_own_pledge_only(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $pledge = BountyPledge::factory()->create([
            'user_id' => $owner->id,
            'amount' => 500,
            'status' => BountyPledge::STATUS_ACTIVE,
        ]);

        $this->actingAs($otherStudent)->get(route('bounties.edit', $pledge))->assertForbidden();
        $this->actingAs($otherStudent)->delete(route('bounties.destroy', $pledge))->assertForbidden();

        $this->actingAs($owner)
            ->put(route('bounties.update', $pledge), [
                'amount' => 800,
                'message' => 'Increased reward pledge.',
                'status' => BountyPledge::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('bounties.show', $pledge));

        $this->assertDatabaseHas('bounty_pledges', [
            'id' => $pledge->id,
            'amount' => 800,
        ]);

        $this->actingAs($owner)
            ->patch(route('bounties.withdraw', $pledge))
            ->assertRedirect(route('bounties.show', $pledge));

        $this->assertDatabaseHas('bounty_pledges', [
            'id' => $pledge->id,
            'status' => BountyPledge::STATUS_WITHDRAWN,
        ]);

        $this->actingAs($owner)
            ->delete(route('bounties.destroy', $pledge))
            ->assertRedirect(route('bounties.index'));

        $this->assertDatabaseMissing('bounty_pledges', ['id' => $pledge->id]);
    }
}
