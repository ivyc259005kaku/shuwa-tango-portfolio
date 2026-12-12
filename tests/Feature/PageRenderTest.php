<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * 各画面がエラーなく表示されるか（新しいデザインの部品・ラベル・メニュー）
 */
class PageRenderTest extends TestCase
{
    use CreatesQuizData;
    use RefreshDatabase;

    public function test_guest_pages(): void
    {
        $this->get('/login')->assertOk()->assertSee('<label for="email"', false)->assertSee('data-password-toggle="password"', false);
        $this->get('/register')->assertOk()->assertSee('<label for="password_confirmation"', false);
        $this->get('/forgot-password')->assertOk()->assertSee('再設定リンクを送信');
        $this->get('/reset-password/dummy-token?email=a@example.com')->assertOk()->assertSee('新しいパスワードの設定');
    }

    public function test_login_error_is_shown(): void
    {
        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login');

        $this->get('/login')->assertOk()->assertSee('role="alert"', false);
    }

    public function test_progress_pages(): void
    {
        $user = User::factory()->create();
        $sign = $this->createSign('迷惑');
        $this->recordAnswer($user, $sign, false, now()->subHour());
        $this->recordAnswer($user, $sign, false);

        $this->actingAs($user)->get('/progress')->assertOk()->assertSee('aria-current="page"', false)->assertSee('苦手な単語を見る');
        $this->actingAs($user)->get('/progress/weak-words')
            ->assertOk()
            ->assertSee('迷惑')
            ->assertSee('2回まちがえ')
            ->assertSee('手話のイラスト：迷惑', false);
    }

    public function test_weak_words_empty(): void
    {
        $this->actingAs(User::factory()->create())->get('/progress/weak-words')->assertOk()->assertSee('苦手な単語はありません。');
    }

    public function test_account_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/account')
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('ログアウト')
            ->assertSee('data-password-toggle="delete_password"', false)
            ->assertSee('退会手続きへ進む');
    }

    public function test_admin_words_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->createSign('ありがとう');

        $this->actingAs($admin)->get('/admin/words')
            ->assertOk()
            ->assertSee('単語管理')
            ->assertSee('ありがとう')
            ->assertDontSee('aria-current', false);
    }
}
