<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $user = User::factory()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
            'password' => 'test-password-123',
        ]);

        $user->role = 'super_admin';
        $user->save();

        return $user;
    }

    public function test_super_admin_can_log_in_and_receive_admin_token(): void
    {
        $user = $this->createAdmin();

        $response = $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@example.test',
            'password' => 'test-password-123',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.role', 'super_admin')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.expires_in', 28800)
            ->assertJsonStructure([
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
                'meta' => ['request_id'],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => $user->getMorphClass(),
            'tokenable_id' => $user->id,
            'name' => 'admin-web',
        ]);
    }

    public function test_student_cannot_log_in_to_admin_api(): void
    {
        User::factory()->create([
            'name' => 'Test Student',
            'email' => 'student@example.test',
            'password' => 'test-password-123',
        ]);

        $response = $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'student@example.test',
            'password' => 'test-password-123',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_admin_can_get_current_user_with_admin_token(): void
    {
        $user = $this->createAdmin();
        $token = $user->createToken('admin-web', ['admin'])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'admin@example.test')
            ->assertJsonPath('data.role', 'super_admin');
    }

    public function test_admin_logout_revokes_current_token(): void
    {
        $user = $this->createAdmin();
        $token = $user->createToken('admin-web', ['admin'])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/admin/auth/logout')
            ->assertOk()
            ->assertJsonPath('data.message', 'تم تسجيل الخروج بنجاح.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => $user->getMorphClass(),
            'tokenable_id' => $user->id,
            'name' => 'admin-web',
        ]);
    }
}
