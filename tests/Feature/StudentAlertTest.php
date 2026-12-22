<?php

namespace Tests\Feature;

use App\Models\ClaimRequest;
use App\Models\FoundItem;
use App\Models\LostReport;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StudentAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_and_review_mail_follow_student_preferences(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $report = LostReport::factory()->create(['user_id' => $student->id]);
        $mail = Mail::mailer('array')->getSymfonyTransport();
        $item = FoundItem::factory()->create(['lost_report_id' => $report->id]);
        $item->update(['description' => 'Updated item description']);
        $this->assertCount(1, $mail->messages());
        $this->assertSame($student->email, $mail->messages()->first()->getOriginalMessage()->getTo()[0]->getAddress());

        $claim = ClaimRequest::factory()->create(['claimant_id' => $student->id, 'status' => 'pending']);
        $claim->update(['status' => 'approved']);
        $this->assertCount(2, $mail->messages());
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'claim_resolution', 'subject_id' => $claim->id]);

        NotificationPreference::forUser($student->id)->update(['email_on_match' => false, 'email_on_claim_update' => false]);
        FoundItem::factory()->create(['lost_report_id' => $report->id]);
        $other = ClaimRequest::factory()->create(['claimant_id' => $student->id, 'status' => 'pending']);
        $other->update(['status' => 'rejected']);
        $this->assertCount(2, $mail->messages());
    }
}
