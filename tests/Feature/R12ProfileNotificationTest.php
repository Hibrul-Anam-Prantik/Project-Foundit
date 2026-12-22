<?php

namespace Tests\Feature;

use App\Models\ClaimRequest;
use App\Models\FoundItem;
use App\Models\LostReport;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\ClaimStatusUpdatedNotification;
use App\Notifications\LostItemMatchedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class R12ProfileNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_update_contact_details(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name' => 'Updated Student Name',
                'student_id' => '23101999',
                'department' => 'EEE',
                'phone' => '01812345678',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Updated Student Name',
            'student_id' => '23101999',
            'department' => 'EEE',
            'phone' => '01812345678',
        ]);
    }

    public function test_student_can_view_lost_found_and_claim_history(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        LostReport::factory()->create([
            'user_id' => $student->id,
            'item_name' => 'My Lost Headphones',
        ]);
        FoundItem::factory()->create([
            'reporter_id' => $student->id,
            'item_name' => 'Found Graphing Calculator',
        ]);
        ClaimRequest::factory()->create([
            'claimant_id' => $student->id,
        ]);

        $response = $this->actingAs($student)->get(route('profile.history'));

        $response->assertOk();
        $response->assertSee('My Lost Headphones');
        $response->assertSee('Found Graphing Calculator');
    }

    public function test_student_can_update_notification_preferences_and_alerts_respect_them(): void
    {
        Notification::fake();
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->put(route('profile.notifications.update'), [
                'email_on_match' => '1',
                // email_on_claim_update omitted -> false
            ])
            ->assertRedirect(route('profile.notifications'));

        $prefs = NotificationPreference::forUser($student->id);
        $this->assertTrue($prefs->email_on_match);
        $this->assertFalse($prefs->email_on_claim_update);

        $matchNotification = new LostItemMatchedNotification(1, 'Wallet', 91.5);
        $claimNotification = new ClaimStatusUpdatedNotification(2, 'Wallet', 'approved');

        $this->assertSame(['mail'], $matchNotification->via($student));
        $this->assertSame([], $claimNotification->via($student));
    }
}
