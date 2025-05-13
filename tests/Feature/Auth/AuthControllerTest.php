<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;


    public function test_user_can_register(): void
    {
        $userData = [
            'name' => 'Test User',
            'email' => 'register@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson(route('auth.register'), $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
                'token',
            ])
            ->assertJsonPath('user.email', 'register@example.com');

        $this->assertDatabaseHas('users', [
            'email' => 'register@example.com',
        ]);
    }

    public function test_registration_requires_valid_data(): void
    {
        $this->postJson(route('auth.register'), ['name' => 'Test']) // Missing email, password
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $password = 'ValidPassword123';
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make($password), // Manually hash if not using User factory default
        ]);

        $response = $this->postJson(route('auth.login'), [
            'email' => $user->email,
            'password' => $password,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
                'token',
            ])
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'loginfail@example.com',
            'password' => 'password',
        ]);

        $this->postJson(route('auth.login'), [
            'email' => 'loginfail@example.com',
            'password' => 'wrongpassword',
        ])->assertStatus(401)
            ->assertJson(['message' => 'Invalid login details']);
    }

    public function test_authenticated_user_can_fetch_their_details(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson(route('auth.user'));

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
    }

    public function test_unauthenticated_user_cannot_fetch_user_details(): void
    {
        $this->getJson(route('auth.user'))->assertStatus(401);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken; // Create a token to invalidate

        // Sanctum needs the token to be associated with the request for currentAccessToken()
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson(route('auth.logout'));

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logged out successfully']);

        // Verify the specific token used is now gone.
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }
}
