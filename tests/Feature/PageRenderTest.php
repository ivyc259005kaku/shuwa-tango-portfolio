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

    public function test_auth_pages_show_arigatou_illustration_from_db(): void
    {
        $sign = $this->createSign('ありがとう', 'signs/01.png');
        $this->createSign('迷惑', 'signs/04.png');

        foreach (['/login', '/register', '/forgot-password'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('手話単語学習')
                ->assertSee('src="'.asset('storage/'.$sign->image_path).'"', false)
                ->assertSee('alt="手話で「ありがとう」を表す女性のイラスト"', false)
                ->assertDontSee('signs/04.png');
        }
    }

    public function test_auth_pages_work_without_arigatou_sign(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('「ありがとう」を表す', false);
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
        $this->createSign('ありがとう', 'signs/01.png');

        $html = $this->actingAs($admin)->get('/admin/words')
            ->assertOk()
            ->assertSee('単語管理')
            ->assertSee('ありがとう')
            ->getContent();

        // ヘッダー：ロゴは DB の「ありがとう」の画像（alt は空）、タブは今いるページ、ログアウトは POST＋CSRF
        $this->assertStringContainsString('<img src="'.asset('storage/signs/01.png').'" alt=""', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'), 'タブは「単語管理」だけ');
        $this->assertMatchesRegularExpression('/<a href="[^"]*\/admin\/words"\s+aria-current="page"/', $html);
        $this->assertMatchesRegularExpression('/<form method="POST" action="[^"]*\/logout">\s*<input type="hidden" name="_token"/', $html);
        $this->assertStringContainsString('aria-label="ログアウト"', $html);
        $this->assertStringContainsString('<span class="sm:hidden">管理</span><span class="hidden sm:inline">管理画面</span>', $html);
    }

    public function test_admin_header_without_arigatou_sign(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get('/admin/words')->assertOk()->assertDontSee('alt=""', false);
    }
}
