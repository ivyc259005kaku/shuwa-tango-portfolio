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
                ->assertSee('src="'.$sign->imageUrl().'"', false)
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
        $this->assertStringContainsString('<img src="'.\App\Models\Sign::imageUrlFor('signs/01.png').'" alt=""', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'), 'タブは「単語管理」だけ');
        $this->assertMatchesRegularExpression('/<a href="[^"]*\/admin\/words"\s+aria-current="page"/', $html);
        $this->assertMatchesRegularExpression('/<form method="POST" action="[^"]*\/logout">\s*<input type="hidden" name="_token"/', $html);
        $this->assertStringContainsString('aria-label="ログアウト"', $html);
        $this->assertStringContainsString('<span class="sm:hidden">管理</span><span class="hidden sm:inline">管理画面</span>', $html);
    }

    public function test_admin_word_card(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $sign = $this->createSign('ありがとう', 'signs/01.png');

        $html = $this->actingAs($admin)->get('/admin/words')->assertOk()->getContent();

        // 単語名は見出し、正解の札だけ緑で「(正解)」付き
        $this->assertStringContainsString('<h3 id="sign-title-'.$sign->id.'"', $html);
        $this->assertSame(1, substr_count($html, '(正解)'));
        $this->assertMatchesRegularExpression('/<li class="[^"]*bg-ok-bg[^"]*">.*?ありがとう\(正解\)\s*<\/li>/s', $html);
        $this->assertStringNotContainsString('ありがとうはずれA(正解)', $html);

        // 削除は確認を出してから、POST＋DELETE＋CSRF で送る（確認文の単語名は JS の文字列として安全に埋め込む）
        $action = preg_quote(route('admin.words.destroy', $sign), '/');
        $this->assertMatchesRegularExpression(
            '/<form method="POST" action="'.$action.'"\s+onsubmit="return confirm\(\'「ありがとう」を削除しますか？[^"]*\'\);">\s*'
            .'<input type="hidden" name="_token"[^>]*>\s*<input type="hidden" name="_method" value="DELETE">/u',
            $html
        );

        // 編集ボタンは開閉の状態を伝える
        $this->assertStringContainsString('aria-expanded="false" aria-controls="edit-form-'.$sign->id.'"', $html);

        // 編集フォームの画像欄：今の画像を表示し、「画像を差し替える」ボタン（label）の中にファイル選択がある
        $this->assertMatchesRegularExpression(
            '/<img src="'.preg_quote(\App\Models\Sign::imageUrlFor('signs/01.png'), '/').'" alt="今のイラスト：ありがとう" data-preview/u',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<label [^>]*>\s*画像を差し替える\s*<input type="file" name="image" accept="image\/png,image\/jpeg,image\/webp"[^>]*data-image-input/u',
            $html
        );
        $this->assertStringContainsString('aria-describedby="image-status-'.$sign->id.'"', $html);
    }

    public function test_admin_delete_confirm_escapes_word(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->createSign('A"\'<b>');

        $html = $this->actingAs($admin)->get('/admin/words')->assertOk()->getContent();

        // 単語名に記号があっても、onsubmit の属性や JS の文字列を壊さない
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertMatchesRegularExpression('/onsubmit="return confirm\(\'[^"\'<>]*\'\);"/', $html);
    }

    public function test_admin_header_without_arigatou_sign(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get('/admin/words')->assertOk()->assertDontSee('alt=""', false);
    }
}
