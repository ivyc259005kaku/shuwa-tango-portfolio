<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizResult;
use App\Models\QuizSession;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * 結果画面：まちがえた単語と「あなたの答え」、選択肢が消えた場合、復習
 */
class QuizResultTest extends TestCase
{
    use CreatesQuizData;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        foreach (['ありがとう', '迷惑', '簡単'] as $word) {
            $this->createSign($word);
        }
    }

    private function currentSignId(): int
    {
        return session('quiz.queue')[session('quiz.index')];
    }

    /** 1問目だけまちがえて、最後まで解く。まちがえた単語と選んだ選択肢を返す */
    private function playWithOneMistake(): array
    {
        $this->actingAs($this->user)->get('/quiz');

        $missedSign = Sign::find($this->currentSignId());
        $wrong = QuizOption::where('sign_id', $missedSign->id)->where('is_correct', false)->firstOrFail();
        $this->post('/quiz/answer', ['option_id' => $wrong->id]);
        $this->get('/quiz/next');

        for ($i = 0; $i < 2; $i++) {
            $correct = QuizOption::where('sign_id', $this->currentSignId())->where('is_correct', true)->firstOrFail();
            $this->post('/quiz/answer', ['option_id' => $correct->id]);
            $this->get('/quiz/next');
        }

        return [$missedSign, $wrong];
    }

    public function test_chosen_option_is_saved(): void
    {
        [$sign, $wrong] = $this->playWithOneMistake();

        $this->assertSame($wrong->id, QuizResult::where('sign_id', $sign->id)->value('quiz_option_id'));
    }

    public function test_result_shows_score_mistakes_and_chosen_answer(): void
    {
        [$sign, $wrong] = $this->playWithOneMistake();

        $this->get('/quiz/result')
            ->assertOk()
            ->assertSeeText('正解率 67%')
            ->assertSee('まちがえた単語')
            ->assertSee($sign->words->first()->word)
            ->assertSee("あなたの答え：{$wrong->word}")
            ->assertSee('まちがえた1語を復習');

        $this->assertSame([$sign->id], session('quiz.review_ids'));
        $this->assertSame(0, QuizSession::count());
    }

    public function test_result_can_be_reloaded(): void
    {
        $this->playWithOneMistake();

        $this->get('/quiz/result')->assertOk();
        $this->get('/quiz/result')->assertOk()->assertSeeText('正解率 67%');
    }

    public function test_perfect_score_has_no_review_button(): void
    {
        $this->actingAs($this->user)->get('/quiz');
        for ($i = 0; $i < 3; $i++) {
            $correct = QuizOption::where('sign_id', $this->currentSignId())->where('is_correct', true)->firstOrFail();
            $this->post('/quiz/answer', ['option_id' => $correct->id]);
            $this->get('/quiz/next');
        }

        $this->get('/quiz/result')
            ->assertOk()
            ->assertSee('全問正解！')
            ->assertDontSee('まちがえた単語')
            ->assertDontSee('語を復習');
    }

    public function test_deleted_option_does_not_break_result(): void
    {
        [$sign, $wrong] = $this->playWithOneMistake();

        // 管理者が単語を編集して、選択肢が作り直された場合
        $wrong->delete();

        $this->assertNull(QuizResult::where('sign_id', $sign->id)->value('quiz_option_id'), 'nullOnDelete');
        $this->get('/quiz/result')
            ->assertOk()
            ->assertSee($sign->words->first()->word)
            ->assertDontSee('あなたの答え');
    }

    public function test_review_uses_only_session_ids(): void
    {
        [$sign] = $this->playWithOneMistake();
        $this->get('/quiz/result');

        $others = Sign::where('id', '!=', $sign->id)->pluck('id')->all();

        // リクエストで別の単語の ID を送っても使わない
        $this->post('/quiz/review', ['sign_ids' => $others])->assertRedirect(route('quiz.question'));

        $this->assertSame([$sign->id], session('quiz.queue'));
        $this->assertSame(0, session('quiz.index'));
    }

    public function test_review_without_mistakes_goes_home(): void
    {
        $this->actingAs($this->user)->post('/quiz/review')->assertRedirect(route('home'));
    }

    public function test_review_requires_login(): void
    {
        $this->post('/quiz/review')->assertRedirect(route('login'));
    }

    public function test_result_without_quiz_goes_home(): void
    {
        $this->actingAs($this->user)->get('/quiz/result')->assertRedirect(route('home'));
    }
}
