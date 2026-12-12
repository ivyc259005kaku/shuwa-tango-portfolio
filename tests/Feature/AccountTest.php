<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * ⑦ パスワード変更でほかの端末がログアウトされること ／ 退会の本人確認
 */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'wrong',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_current_device_stays_logged_in_after_password_change(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/home')->assertOk();

        $this->put('/account/password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('account.index'));

        $this->get('/home')->assertOk();
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_other_devices_are_logged_out_after_password_change(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        // ほかの端末：古いパスワードのハッシュがセッションに保存されている状態
        $otherDevice = ['password_hash_web' => $oldHash];
        $this->actingAs($user)->withSession($otherDevice)->get('/home')->assertOk();

        // パスワードが変わる
        $user->forceFill(['password' => 'new-password-123'])->save();

        // ほかの端末で次に開いたとき、ログイン画面へ戻される
        $this->actingAs($user)->withSession($otherDevice)->get('/home')->assertRedirect(route('login'));
    }

    public function test_account_deletion_requires_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/account', ['password' => 'wrong'])
            ->assertSessionHasErrorsIn('deleteAccount', 'password');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)->delete('/account', ['password' => 'password'])
            ->assertRedirect(route('login'));
        $this->assertNull($user->fresh());
        $this->assertGuest();
    }
}
