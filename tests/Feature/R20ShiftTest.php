<?php

namespace Tests\Feature;

use App\Models\ShiftRoster;
use App\Models\User;
use Database\Seeders\R20CoordinatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class R20ShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_the_shift_roster(): void
    {
        $this->get(route('shifts.index'))->assertRedirect(route('login'));
    }

    public function test_students_and_security_are_blocked(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $shift = ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        foreach (['student', 'security'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('shifts.index'))->assertForbidden();
            $this->actingAs($user)->get(route('shifts.create'))->assertForbidden();
            $this->actingAs($user)->post(route('shifts.store'), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-21',
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])->assertForbidden();
            $this->actingAs($user)->get(route('shifts.edit', $shift))->assertForbidden();
            $this->actingAs($user)->put(route('shifts.update', $shift), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-21',
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('shifts.destroy', $shift))->assertForbidden();
            $this->actingAs($user)->getJson(route('shifts.availability', [
                'shift_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '11:00',
            ]))->assertForbidden();
        }

        $this->assertDatabaseCount('shift_rosters', 1);
        $this->assertDatabaseHas('shift_rosters', [
            'id' => $shift->id,
            'coordinator_id' => $coordinator->id,
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
    }

    public function test_class_coordinator_can_create_update_and_delete_their_own_shift(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $other = User::factory()->create(['role' => 'coordinator', 'department' => 'EEE']);

        // The coordinator form has no coordinator field, and even if the id
        // is tampered with on update, ownership stays with the logged-in user.
        $this->actingAs($coordinator)
            ->post(route('shifts.store'), [
                'shift_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('shifts.index'));

        $this->assertDatabaseHas('shift_rosters', [
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20 00:00:00',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $shift = ShiftRoster::firstOrFail();

        // Coordinators never see the coordinator selector: their own shift
        // is always saved for themselves.
        $this->actingAs($coordinator)
            ->get(route('shifts.edit', $shift))
            ->assertOk()
            ->assertDontSee('name="coordinator_id"', false)
            ->assertDontSee('ID '.$coordinator->id.' - CSE')
            ->assertDontSee('ID '.$other->id.' - EEE');

        $this->actingAs($coordinator)
            ->put(route('shifts.update', $shift), [
                'coordinator_id' => $other->id,
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ])
            ->assertRedirect(route('shifts.index'));

        $this->assertDatabaseHas('shift_rosters', [
            'id' => $shift->id,
            'coordinator_id' => $coordinator->id,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->actingAs($coordinator)
            ->delete(route('shifts.destroy', $shift))
            ->assertRedirect(route('shifts.index'));

        $this->assertDatabaseMissing('shift_rosters', ['id' => $shift->id]);
    }

    public function test_class_coordinator_cannot_manage_another_coordinators_shift(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $other = User::factory()->create(['role' => 'coordinator', 'department' => 'EEE']);

        $theirs = ShiftRoster::factory()->create([
            'coordinator_id' => $other->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->actingAs($coordinator)->get(route('shifts.edit', $theirs))->assertForbidden();
        $this->actingAs($coordinator)->put(route('shifts.update', $theirs), [
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-21',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ])->assertForbidden();
        $this->actingAs($coordinator)->delete(route('shifts.destroy', $theirs))->assertForbidden();

        $this->assertDatabaseCount('shift_rosters', 1);
        $this->assertDatabaseHas('shift_rosters', [
            'id' => $theirs->id,
            'coordinator_id' => $other->id,
            'shift_date' => '2026-12-20 00:00:00',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
    }

    public function test_admin_can_add_reschedule_and_delete_a_shift(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        $this->actingAs($admin)
            ->post(route('shifts.store'), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('shifts.index'));

        $this->assertDatabaseHas('shift_rosters', [
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20 00:00:00',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $shift = ShiftRoster::firstOrFail();

        // The new time overlaps the shift's own old time; that must be allowed
        // because editing a shift ignores the shift itself.
        $this->actingAs($admin)
            ->put(route('shifts.update', $shift), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ])
            ->assertRedirect(route('shifts.index'));

        $this->assertDatabaseHas('shift_rosters', [
            'id' => $shift->id,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->actingAs($admin)
            ->delete(route('shifts.destroy', $shift))
            ->assertRedirect(route('shifts.index'));

        $this->assertDatabaseMissing('shift_rosters', ['id' => $shift->id]);
    }

    public function test_shift_form_asks_for_date_and_times_before_the_coordinator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        $this->actingAs($admin)
            ->get(route('shifts.create'))
            ->assertOk()
            ->assertSeeInOrder(['Shift Date', 'Start Time', 'End Time', 'Coordinator'], false);
    }

    public function test_admin_roster_shows_coordinators_by_id_and_department_not_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $cse = User::factory()->create([
            'role' => 'coordinator',
            'department' => 'CSE',
            'name' => 'Hidden Demo Name',
        ]);

        $eee = User::factory()->create([
            'role' => 'coordinator',
            'department' => 'EEE',
            'name' => 'Another Hidden Name',
        ]);

        ShiftRoster::factory()->create([
            'coordinator_id' => $cse->id,
            'shift_date' => '2026-12-20',
        ]);
        ShiftRoster::factory()->create([
            'coordinator_id' => $eee->id,
            'shift_date' => '2026-12-21',
        ]);

        $this->actingAs($admin)
            ->get(route('shifts.index'))
            ->assertOk()
            ->assertSee('ID '.$cse->id.' - CSE')
            ->assertSee('ID '.$eee->id.' - EEE')
            ->assertDontSee('Hidden Demo Name')
            ->assertDontSee('Another Hidden Name')
            ->assertSee('Add Shift')
            ->assertSee('Class coordinator');

        $this->actingAs($admin)
            ->get(route('shifts.create'))
            ->assertOk()
            ->assertSee('ID '.$cse->id.' - CSE')
            ->assertSee('ID '.$eee->id.' - EEE')
            ->assertDontSee('Hidden Demo Name')
            ->assertDontSee('Another Hidden Name');
    }

    public function test_class_coordinator_sees_and_manages_only_their_own_shifts(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $other = User::factory()->create(['role' => 'coordinator', 'department' => 'EEE']);

        $mine = ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $theirs = ShiftRoster::factory()->create([
            'coordinator_id' => $other->id,
            'shift_date' => '2026-12-21',
            'start_time' => '13:00',
            'end_time' => '15:00',
        ]);

        $this->actingAs($coordinator)
            ->get(route('shifts.index'))
            ->assertOk()
            ->assertSee('My Shifts')
            ->assertSee('Add Shift')
            ->assertSee(route('shifts.edit', $mine))
            ->assertSee(route('shifts.destroy', $mine))
            ->assertDontSee('<th>Coordinator</th>', false)
            ->assertDontSee('ID '.$coordinator->id.' - CSE')
            ->assertDontSee('ID '.$other->id.' - EEE')
            ->assertDontSee(route('shifts.edit', $theirs))
            ->assertDontSee(route('shifts.destroy', $theirs));

        // Coordinator forms have no coordinator selector, only date/times.
        $this->actingAs($coordinator)
            ->get(route('shifts.create'))
            ->assertOk()
            ->assertDontSee('name="coordinator_id"', false)
            ->assertDontSee('ID '.$coordinator->id.' - CSE')
            ->assertDontSee('ID '.$other->id.' - EEE')
            ->assertSeeInOrder(['Shift Date', 'Start Time', 'End Time'], false);
    }

    public function test_class_coordinator_availability_and_overlap_checks_work(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->actingAs($coordinator)
            ->getJson(route('shifts.availability', [
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ]))
            ->assertOk()
            ->assertExactJson(['busy' => [$coordinator->id]]);

        $this->actingAs($coordinator)
            ->post(route('shifts.store'), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ])
            ->assertSessionHasErrors(['start_time']);

        $this->assertDatabaseCount('shift_rosters', 1);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        $this->actingAs($admin)
            ->post(route('shifts.store'), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '09:00',
            ])
            ->assertSessionHasErrors(['end_time']);

        $this->assertDatabaseCount('shift_rosters', 0);
    }

    public function test_only_users_with_the_coordinator_role_can_be_assigned(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->post(route('shifts.store'), [
                'coordinator_id' => $student->id,
                'shift_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertSessionHasErrors(['coordinator_id']);

        $this->assertDatabaseCount('shift_rosters', 0);
    }

    public function test_a_coordinator_cannot_be_double_booked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->actingAs($admin)
            ->post(route('shifts.store'), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ])
            ->assertSessionHasErrors(['start_time']);

        $this->assertDatabaseCount('shift_rosters', 1);
    }

    public function test_back_to_back_shifts_are_allowed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->actingAs($admin)
            ->post(route('shifts.store'), [
                'coordinator_id' => $coordinator->id,
                'shift_date' => '2026-12-20',
                'start_time' => '11:00',
                'end_time' => '13:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('shift_rosters', 2);
    }

    public function test_availability_marks_busy_coordinators_and_ignores_the_edited_shift(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $busy = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        User::factory()->create(['role' => 'coordinator', 'department' => 'EEE']);

        $shift = ShiftRoster::factory()->create([
            'coordinator_id' => $busy->id,
            'shift_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->actingAs($admin)
            ->getJson(route('shifts.availability', [
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ]))
            ->assertOk()
            ->assertExactJson(['busy' => [$busy->id]]);

        // Editing this same shift must not mark its own coordinator busy.
        $this->actingAs($admin)
            ->getJson(route('shifts.availability', [
                'shift_date' => '2026-12-20',
                'start_time' => '10:00',
                'end_time' => '12:00',
                'ignore' => $shift->id,
            ]))
            ->assertOk()
            ->assertExactJson(['busy' => []]);
    }

    public function test_upcoming_counts_only_shifts_that_have_not_started_in_dhaka_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-22 14:00:00', 'Asia/Dhaka'));

        $admin = User::factory()->create(['role' => 'admin']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        // Already started earlier today.
        ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-22',
            'start_time' => '13:00',
            'end_time' => '15:00',
        ]);

        // Starts later today.
        ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-22',
            'start_time' => '15:00',
            'end_time' => '17:00',
        ]);

        // Starts tomorrow.
        ShiftRoster::factory()->create([
            'coordinator_id' => $coordinator->id,
            'shift_date' => '2026-12-23',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $this->actingAs($admin)
            ->get(route('shifts.index'))
            ->assertOk()
            ->assertViewHas('counts', function (array $counts) {
                return $counts['today'] === 2 && $counts['upcoming'] === 2;
            });
    }

    public function test_deleting_a_coordinator_removes_their_shifts(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);
        $shift = ShiftRoster::factory()->create(['coordinator_id' => $coordinator->id]);

        $coordinator->delete();

        $this->assertDatabaseMissing('shift_rosters', ['id' => $shift->id]);
    }

    public function test_coordinator_seeder_adds_missing_departments_without_duplicates(): void
    {
        // One CSE coordinator already exists and must be reused.
        User::factory()->create(['role' => 'coordinator', 'department' => 'CSE']);

        $this->seed(R20CoordinatorSeeder::class);
        $this->seed(R20CoordinatorSeeder::class);

        foreach (['EEE', 'CSE', 'Pharmacy', 'Microbiology', 'Architecture'] as $department) {
            $this->assertSame(
                1,
                User::where('role', 'coordinator')->where('department', $department)->count(),
                "Expected exactly one coordinator in {$department}"
            );
        }

        $this->assertSame(5, User::where('role', 'coordinator')->count());
    }
}
