<?php

namespace Tests\Feature;

use App\Models\QuizSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * ホーム画面：データがない部分は表示しない／中断中のクイズ／苦手な単語／下のメニュー
 */
class HomeTest extends TestCase
{
    use CreatesQuizData;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_new_user_sees_start_button_without_streak_or_weak_words(): void
    {
        $this->createSign('ありがとう');

        $this->actingAs($this->user)->get('/home')
            ->assertOk()
            ->assertSee('今日も少しずつ')
            ->assertSee('クイズを始める')
            ->assertDontSee('続きから')
            ->assertDontSee('日連続で学習中')
            ->assertDontSee('苦手な単語');
    }

    public function test_paused_quiz_shows_resume_with_position(): void
    {
        $signs = collect(range(1, 8))->map(fn ($i) => $this->createSign("単語{$i}"));
        QuizSession::create([
            'user_id' => $this->user->id,
            'queue' => $signs->pluck('id')->all(),
            'current_index' => 2,
            'correct_count' => 1,
        ]);

        $this->actingAs($this->user)->get('/home')
            ->assertOk()
            ->assertSee('続きから（3 / 8問）')
            ->assertSee('新しく始める')
            ->assertSee(route('quiz.resume'));
    }

    public function test_streak_label_and_weak_words_are_shown(): void
    {
        $sign = $this->createSign('迷惑');
        $this->recordAnswer($this->user, $sign, false, now()->subDay());
        $this->recordAnswer($this->user, $sign, false, now());

        $this->actingAs($this->user)->get('/home')
            ->assertOk()
            ->assertSee('2日連続で学習中')
            ->assertSee('苦手な単語')
            ->assertSee('手話のイラスト：迷惑', false)
            ->assertSee('2回まちがえ');
    }

    public function test_bottom_nav_marks_current_page(): void
    {
        $html = $this->actingAs($this->user)->get('/home')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<a href="[^"]*\/home"\s+aria-current="page"/', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        foreach (['ホーム', 'クイズ', '進み具合', '設定'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
    }

    public function test_nav_quiz_link_resumes_paused_quiz(): void
    {
        $sign = $this->createSign('A');
        $html = $this->actingAs($this->user)->get('/home')->getContent();
        $this->assertStringContainsString('href="'.route('quiz.start').'"', $html);

        QuizSession::create(['user_id' => $this->user->id, 'queue' => [$sign->id], 'current_index' => 0, 'correct_count' => 0]);
        $html = $this->actingAs($this->user)->get('/account')->getContent();
        $this->assertStringContainsString('href="'.route('quiz.resume').'"', $html);
    }
}
