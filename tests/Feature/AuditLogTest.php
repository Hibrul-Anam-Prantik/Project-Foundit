<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_activity_by_actor_event_type_and_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherActor = User::factory()->create(['role' => 'student']);

        $matching = AuditLog::create([
            'actor_id' => $admin->id,
            'event_type' => AuditLog::EVENT_ROLE_CHANGED,
            'description' => 'Matching role update',
        ]);
        AuditLog::create([
            'actor_id' => $otherActor->id,
            'event_type' => AuditLog::EVENT_POLICY_CHANGED,
            'description' => 'Different activity',
        ]);
        DB::table('audit_logs')->where('id', $matching->id)->update([
            'created_at' => now()->subDay()->startOfDay(),
        ]);

        $this->actingAs($admin)
            ->get(route('audit-logs.index', [
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->subDay()->toDateString(),
                'actor_id' => $admin->id,
                'event_type' => AuditLog::EVENT_ROLE_CHANGED,
            ]))
            ->assertOk()
            ->assertSee('Matching role update')
            ->assertDontSee('Different activity');
    }

    public function test_admin_can_export_filtered_logs_as_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        AuditLog::create([
            'actor_id' => $admin->id,
            'event_type' => AuditLog::EVENT_CLAIM_RESOLUTION,
            'description' => 'Claim resolved for report 12',
        ]);

        $this->actingAs($admin)
            ->get(route('audit-logs.export', ['event_type' => AuditLog::EVENT_CLAIM_RESOLUTION]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition');
    }

    public function test_role_changes_are_logged_with_before_and_after_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin);
        $target->update(['role' => 'security']);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'event_type' => AuditLog::EVENT_ROLE_CHANGED,
            'subject_type' => 'User',
            'subject_id' => $target->id,
            'old_values' => json_encode(['role' => 'student']),
            'new_values' => json_encode(['role' => 'security']),
        ]);
    }

    public function test_claim_status_changes_are_logged_as_resolutions(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $report = LostReport::factory()->create([
            'user_id' => $student->id,
            'status' => LostReport::STATUS_SEARCHING,
        ]);

        $this->actingAs($student)
            ->patch(route('lost-reports.update-status', $report), [
                'status' => LostReport::STATUS_RECOVERED,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $student->id,
            'event_type' => AuditLog::EVENT_CLAIM_RESOLUTION,
            'subject_type' => 'LostReport',
            'subject_id' => $report->id,
        ]);
    }

    public function test_item_category_policy_changes_are_logged(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('categories.store'), [
                'name' => 'Special Category',
                'description' => 'A policy taxonomy entry.',
            ])
            ->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Special Category')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'event_type' => AuditLog::EVENT_POLICY_CHANGED,
            'subject_type' => 'Category',
            'subject_id' => $category->id,
        ]);
    }

    public function test_only_admins_can_change_item_category_policies(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $this->actingAs($security)
            ->post(route('categories.store'), ['name' => 'Restricted category'])
            ->assertForbidden();
    }

    public function test_only_admins_can_view_or_export_audit_logs(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $this->actingAs($security)->get(route('audit-logs.index'))->assertForbidden();
        $this->actingAs($security)->get(route('audit-logs.export'))->assertForbidden();
    }

    public function test_admin_navigation_uses_the_named_categories_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('notices.index'))
            ->assertOk()
            ->assertSee(route('categories.index'))
            ->assertSee('Categories');
    }

    public function test_category_pages_include_navigation_back_to_the_main_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Test category']);

        foreach ([
            route('categories.index'),
            route('categories.create'),
            route('categories.edit', $category),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee(route('notices.index'));
        }
    }
}
