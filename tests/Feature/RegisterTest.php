<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ③ マスアサインメント：登録画面から管理者になれないこと
 */
class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_normal_user(): void
    {
        $this->post('/register', [
            'name' => '手話 太郎',
            'email' => 'taro@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'taro@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_role_sent_in_request_is_ignored(): void
    {
        $this->post('/register', [
            'name' => '悪意 ある人',
            'email' => 'attacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $this->assertSame('user', User::where('email', 'attacker@example.com')->value('role'));
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = new User(['name' => 'x', 'email' => 'x@example.com', 'password' => 'secret123', 'role' => 'admin']);

        $this->assertNull($user->role);
        $this->assertNotContains('role', $user->getFillable());
    }
}
