<?php

namespace Tests\Feature;

use App\Models\ClaimRequest;
use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class R17ClaimRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_claim_for_available_found_item(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'student']);
        $item = FoundItem::factory()->create(['status' => FoundItem::STATUS_AVAILABLE]);
        $proofFile = UploadedFile::fake()->image('receipt.jpg');

        $response = $this->actingAs($student)->post(route('claims.store'), [
            'found_item_id' => $item->id,
            'proof_description' => 'Laptop sleeve has a red BRACU sticker inside the front pocket.',
            'proof_file' => $proofFile,
        ]);

        $claim = ClaimRequest::firstOrFail();

        $response->assertRedirect(route('claims.show', $claim));
        $this->assertSame(ClaimRequest::STATUS_PENDING, $claim->status);
        $this->assertSame($student->id, $claim->claimant_id);
        Storage::disk('public')->assertExists($claim->proof_file_path);
    }

    public function test_student_cannot_submit_duplicate_pending_claim_or_claim_unavailable_item(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $availableItem = FoundItem::factory()->create(['status' => FoundItem::STATUS_AVAILABLE]);
        $claimedItem = FoundItem::factory()->create(['status' => FoundItem::STATUS_CLAIMED]);

        ClaimRequest::factory()->create([
            'found_item_id' => $availableItem->id,
            'claimant_id' => $student->id,
            'status' => ClaimRequest::STATUS_PENDING,
        ]);

        $this->actingAs($student)
            ->post(route('claims.store'), [
                'found_item_id' => $availableItem->id,
                'proof_description' => 'Duplicate pending claim attempt with enough characters.',
            ])
            ->assertSessionHasErrors('found_item_id');

        $this->actingAs($student)
            ->post(route('claims.store'), [
                'found_item_id' => $claimedItem->id,
                'proof_description' => 'Trying to claim an already claimed found item.',
            ])
            ->assertSessionHasErrors('found_item_id');
    }

    public function test_student_can_update_evidence_and_cancel_own_pending_claim(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $claim = ClaimRequest::factory()->create([
            'claimant_id' => $student->id,
            'status' => ClaimRequest::STATUS_PENDING,
        ]);

        $this->actingAs($otherStudent)->get(route('claims.show', $claim))->assertForbidden();
        $this->actingAs($otherStudent)->patch(route('claims.cancel', $claim))->assertForbidden();

        $this->actingAs($student)
            ->put(route('claims.update', $claim), [
                'proof_description' => 'Updated detailed proof including serial number 8821-XK.',
            ])
            ->assertRedirect(route('claims.show', $claim));

        $this->assertDatabaseHas('claim_requests', [
            'id' => $claim->id,
            'proof_description' => 'Updated detailed proof including serial number 8821-XK.',
        ]);

        $this->actingAs($student)
            ->patch(route('claims.cancel', $claim))
            ->assertRedirect(route('claims.show', $claim));

        $this->assertDatabaseHas('claim_requests', [
            'id' => $claim->id,
            'status' => ClaimRequest::STATUS_CANCELLED,
        ]);

        // Cannot edit once cancelled
        $this->actingAs($student)->get(route('claims.edit', $claim))->assertForbidden();
    }

    public function test_security_approval_marks_item_claimed_and_auto_rejects_competing_claims(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);
        $item = FoundItem::factory()->create(['status' => FoundItem::STATUS_AVAILABLE]);

        $winningClaim = ClaimRequest::factory()->create([
            'found_item_id' => $item->id,
            'claimant_id' => $studentA->id,
            'status' => ClaimRequest::STATUS_PENDING,
        ]);
        $competingClaim = ClaimRequest::factory()->create([
            'found_item_id' => $item->id,
            'claimant_id' => $studentB->id,
            'status' => ClaimRequest::STATUS_PENDING,
        ]);

        // Students cannot approve claims
        $this->actingAs($studentA)
            ->patch(route('claims.approve', $winningClaim))
            ->assertForbidden();

        $this->actingAs($security)
            ->patch(route('claims.approve', $winningClaim), [
                'review_notes' => 'Matched serial number on student receipt.',
            ])
            ->assertRedirect(route('claims.show', $winningClaim));

        $this->assertDatabaseHas('claim_requests', [
            'id' => $winningClaim->id,
            'status' => ClaimRequest::STATUS_APPROVED,
            'reviewed_by' => $security->id,
        ]);
        $this->assertDatabaseHas('claim_requests', [
            'id' => $competingClaim->id,
            'status' => ClaimRequest::STATUS_REJECTED,
            'reviewed_by' => $security->id,
        ]);
        $this->assertDatabaseHas('found_items', [
            'id' => $item->id,
            'status' => FoundItem::STATUS_CLAIMED,
        ]);
    }

    public function test_security_can_reject_pending_claim_with_reason(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $claim = ClaimRequest::factory()->create(['status' => ClaimRequest::STATUS_PENDING]);

        $this->actingAs($security)
            ->patch(route('claims.reject', $claim), [
                'review_notes' => 'Color and serial digits do not match the found item.',
            ])
            ->assertRedirect(route('claims.show', $claim));

        $this->assertDatabaseHas('claim_requests', [
            'id' => $claim->id,
            'status' => ClaimRequest::STATUS_REJECTED,
            'reviewed_by' => $security->id,
            'review_notes' => 'Color and serial digits do not match the found item.',
        ]);
    }
}
