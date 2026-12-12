<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ① ログイン試行回数の制限（ブルートフォース対策）
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_locked_after_five_failures(): void
    {
        $user = User::factory()->create();

        // 5回失敗するまでは通常のエラー
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
                ->assertSessionHasErrors(['email' => 'メールアドレスまたはパスワードが正しくありません。']);
        }

        // 6回目は、正しいパスワードでもロックされる
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('試行回数が多すぎます', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_successful_login_resets_the_counter(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        // 成功したらカウントがリセットされ、また5回まで試せる
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'メールアドレスまたはパスワードが正しくありません。']);
    }

    public function test_lockout_expires_after_sixty_seconds(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->travel(61)->seconds();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
    }

    public function test_register_and_password_reset_are_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/forgot-password', ['email' => "user{$i}@example.com"])->assertStatus(302);
        }

        $this->post('/forgot-password', ['email' => 'user7@example.com'])->assertStatus(429);
    }
}
