<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * ② パスワード再設定：メールアドレスの登録有無がわからないこと
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'ご入力のメールアドレスが登録されている場合は、パスワード再設定用のリンクを送信しました。';

    public function test_same_message_for_registered_and_unregistered_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status', self::MESSAGE)
            ->assertSessionHasNoErrors();

        $this->post('/forgot-password', ['email' => 'not-registered@example.com'])
            ->assertSessionHas('status', self::MESSAGE)
            ->assertSessionHasNoErrors();

        // 登録済みの人にだけ実際に送られている
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_same_message_when_resend_is_throttled(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        // 60秒以内の再送信（Laravelの制限で送られない）でも同じ文
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status', self::MESSAGE)
            ->assertSessionHasNoErrors();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->post('/login', ['email' => $user->email, 'password' => 'new-password-123'])
            ->assertRedirect(route('home'));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('email');
    }
}
