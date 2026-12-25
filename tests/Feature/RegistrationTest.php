<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private array $details = [
        'name' => 'Campus Student',
        'email' => 'Student@example.test',
        'password' => 'Test-password-42',
        'password_confirmation' => 'Test-password-42',
    ];

    public function test_signup_creates_only_students_and_supports_repeat_login(): void
    {
        $this->get('/')->assertSee(route('register'));
        $this->get('/register')->assertOk()->assertSee('Create account');
        $this->post('/register', $this->details + ['role' => 'admin'])
            ->assertRedirect(route('lost-reports.index'));
        $student = User::sole();
        $this->assertSame('student', $student->role);
        $this->assertTrue(Hash::check($this->details['password'], $student->password));
        $this->assertAuthenticatedAs($student);
        $this->post('/register', $this->details)->assertRedirect('/');
        $this->post('/logout');
        $this->post('/login', $this->details)->assertRedirect(route('lost-reports.index'));
        $this->assertAuthenticatedAs($student);
    }

    public function test_signup_rejects_invalid_input_and_duplicate_addresses(): void
    {
        $this->post('/register', ['email' => 'invalid', 'password' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post('/register', ['password_confirmation' => 'different'] + $this->details)
            ->assertSessionHasErrors('password');
        User::factory()->create(['email' => 'student@example.test']);
        $this->post('/register', $this->details)->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }
}
