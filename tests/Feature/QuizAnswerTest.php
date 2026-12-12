<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizResult;
use App\Models\QuizSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * クイズの回答：二重回答の防止・選択肢の表示順・回答後の中断・飛ばし防止・画面の表示
 */
class QuizAnswerTest extends TestCase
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
        $this->actingAs($this->user)->get('/quiz');
    }

    private function currentSignId(): int
    {
        return session('quiz.queue')[session('quiz.index')];
    }

    private function option(bool $correct): QuizOption
    {
        return QuizOption::where('sign_id', $this->currentSignId())->where('is_correct', $correct)->firstOrFail();
    }

    public function test_answering_twice_is_recorded_only_once(): void
    {
        $correct = $this->option(true);

        $this->post('/quiz/answer', ['option_id' => $correct->id])->assertRedirect(route('quiz.question'));
        // 再読み込み・戻るで、同じ問題にもう一度送られた場合
        $this->post('/quiz/answer', ['option_id' => $correct->id])->assertRedirect(route('quiz.question'));
        $this->post('/quiz/answer', ['option_id' => $this->option(false)->id])->assertRedirect(route('quiz.question'));

        $this->assertSame(1, QuizResult::count());
        $this->assertSame(1, session('quiz.correct'));
        // 回答後の画面は最初の回答のまま
        $this->get('/quiz/question')->assertSee('正解！');
    }

    public function test_option_order_stays_the_same_before_and_after_answering(): void
    {
        $before = $this->get('/quiz/question')->viewData('options')->pluck('id')->all();
        $reloaded = $this->get('/quiz/question')->viewData('options')->pluck('id')->all();

        $this->post('/quiz/answer', ['option_id' => $this->option(true)->id]);
        $after = $this->get('/quiz/question')->viewData('options')->pluck('id')->all();

        $this->assertSame($before, $reloaded);
        $this->assertSame($before, $after);
    }

    public function test_cannot_skip_unanswered_question(): void
    {
        $this->get('/quiz/next')->assertRedirect(route('quiz.question'));

        $this->assertSame(0, session('quiz.index'));
    }

    public function test_wrong_answer_shows_selected_and_correct_option(): void
    {
        $wrong = $this->option(false);
        $correct = $this->option(true);

        $this->post('/quiz/answer', ['option_id' => $wrong->id]);

        $this->get('/quiz/question')
            ->assertOk()
            ->assertSee('おしい！')
            ->assertSee("正解は「{$correct->word}」", false)
            ->assertSee('（あなたの答え）')
            ->assertSee('（正解）')
            ->assertSee('次へ');
    }

    public function test_pausing_after_answering_resumes_from_next_question(): void
    {
        $this->post('/quiz/answer', ['option_id' => $this->option(true)->id]);

        $this->post('/quiz/pause')->assertRedirect(route('home'));

        $saved = QuizSession::where('user_id', $this->user->id)->firstOrFail();
        $this->assertSame(1, $saved->current_index, '答えた問題の次から');
        $this->assertSame(1, $saved->correct_count);

        $this->get('/quiz/resume')->assertRedirect(route('quiz.question'));
        $this->get('/quiz/question')->assertOk()->assertSeeText('全3問中 2 / 3')->assertDontSee('正解！');
    }

    public function test_pausing_before_answering_resumes_from_same_question(): void
    {
        $this->post('/quiz/pause');

        $this->assertSame(0, QuizSession::where('user_id', $this->user->id)->value('current_index'));
    }

    public function test_pausing_after_last_answer_goes_to_result(): void
    {
        for ($i = 0; $i < 2; $i++) {
            $this->post('/quiz/answer', ['option_id' => $this->option(true)->id]);
            $this->get('/quiz/next');
        }
        $this->post('/quiz/answer', ['option_id' => $this->option(true)->id]);

        $this->post('/quiz/pause')->assertRedirect(route('quiz.result'));
        $this->get('/quiz/result')->assertOk()->assertViewHas('correct', 3)->assertViewHas('total', 3);
        $this->assertSame(0, QuizSession::count());
    }

    public function test_question_screen_does_not_reveal_the_answer(): void
    {
        $html = $this->get('/quiz/question')->assertOk()->getContent();

        $this->assertStringContainsString('alt="手話のイラスト（問1）"', $html);
        $this->assertStringContainsString('aria-label="ホームへ戻る（途中から再開できます）"', $html);
        $this->assertStringNotContainsString('aria-current', $html, 'クイズ中は下のメニューを出さない');
    }

    public function test_wide_image_uses_2_to_1_frame(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('signs/wide.png', UploadedFile::fake()->image('wide.png', 1600, 800)->getContent());
        Storage::disk('public')->put('signs/square.png', UploadedFile::fake()->image('square.png', 800, 800)->getContent());

        $wide = $this->createSign('テント', 'signs/wide.png');
        $square = $this->createSign('迷惑', 'signs/square.png');

        $this->assertTrue($wide->isWideImage());
        $this->assertFalse($square->isWideImage());

        // 今の問題を横長の画像の単語にして表示する
        session(['quiz.queue' => [$wide->id, $square->id], 'quiz.index' => 0]);
        $this->get('/quiz/question')->assertOk()->assertSee('aspect-[2/1]', false);

        session(['quiz.index' => 1]);
        $this->get('/quiz/question')->assertOk()->assertDontSee('aspect-[2/1]', false);
    }

    public function test_missing_image_is_not_wide(): void
    {
        Storage::fake('public');

        $this->assertFalse($this->createSign('ない', 'signs/missing.png')->isWideImage());
    }
}
