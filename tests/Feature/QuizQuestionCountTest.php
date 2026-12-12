<?php

namespace Tests\Feature;

use App\Http\Controllers\QuizController;
use App\Models\QuizOption;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * クイズの出題数：10問。ただし単語が10語より少ないときは、その数だけ
 */
class QuizQuestionCountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** 4択の選択肢（1つ目が正解）付きの単語を $count 個作る */
    private function createSigns(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $sign = Sign::create(['image_path' => "signs/{$i}.png"]);
            foreach (["正解{$i}", 'はずれA', 'はずれB', 'はずれC'] as $index => $word) {
                QuizOption::create(['sign_id' => $sign->id, 'word' => $word, 'is_correct' => $index === 0]);
            }
        }
    }

    /** クイズを開始して、出題順（セッションの quiz.queue）を返す */
    private function startQuiz(): array
    {
        $this->actingAs($this->user)->get('/quiz')->assertRedirect(route('quiz.question'));

        return session('quiz.queue');
    }

    public function test_question_count_constant_is_ten(): void
    {
        $this->assertSame(10, QuizController::QUESTION_COUNT);
    }

    public function test_ten_questions_when_more_than_ten_signs(): void
    {
        $this->createSigns(15);

        $queue = $this->startQuiz();

        $this->assertCount(10, $queue);
        $this->assertCount(10, array_unique($queue), '同じ単語が2回出題されないこと');
        $this->actingAs($this->user)->get('/quiz/question')->assertSeeText('全10問中 1 / 10');
    }

    public function test_ten_questions_when_exactly_ten_signs(): void
    {
        $this->createSigns(10);

        $this->assertCount(10, $this->startQuiz());
    }

    public function test_all_signs_are_asked_when_fewer_than_ten(): void
    {
        $this->createSigns(3);

        $queue = $this->startQuiz();

        $this->assertCount(3, $queue);
        $this->assertEqualsCanonicalizing(Sign::pluck('id')->all(), $queue, '登録されている3語がすべて出題されること');
        $this->actingAs($this->user)->get('/quiz/question')->assertSeeText('全3問中 1 / 3');
    }

    public function test_quiz_with_fewer_signs_can_be_finished(): void
    {
        $this->createSigns(3);
        $this->startQuiz();

        // 3問すべてに正解して、結果画面まで進む
        for ($i = 1; $i <= 3; $i++) {
            $signId = session('quiz.queue')[session('quiz.index')];
            $correct = QuizOption::where('sign_id', $signId)->where('is_correct', true)->firstOrFail();

            // 回答後は問題画面へリダイレクトし、そこで回答後の画面を表示する（PRG）
            $this->actingAs($this->user)->post('/quiz/answer', ['option_id' => $correct->id])
                ->assertRedirect(route('quiz.question'));
            $this->actingAs($this->user)->get('/quiz/question')
                ->assertOk()
                ->assertSee('正解！')
                ->assertSeeText("全3問中 {$i} / 3");

            $this->actingAs($this->user)->get('/quiz/next')
                ->assertRedirect($i < 3 ? route('quiz.question') : route('quiz.result'));
        }

        $response = $this->actingAs($this->user)->get('/quiz/result')->assertOk();
        $this->assertSame(3, $response->viewData('total'));
        $this->assertSame(3, $response->viewData('correct'));
    }

    public function test_signs_without_correct_option_are_not_asked(): void
    {
        $this->createSigns(3);

        // 選択肢が1つもない単語
        $noOptions = Sign::create(['image_path' => 'signs/no-options.png']);
        // 選択肢はあるが正解がない単語
        $noCorrect = Sign::create(['image_path' => 'signs/no-correct.png']);
        foreach (['A', 'B', 'C', 'D'] as $word) {
            QuizOption::create(['sign_id' => $noCorrect->id, 'word' => $word, 'is_correct' => false]);
        }

        $queue = $this->startQuiz();

        $this->assertCount(3, $queue);
        $this->assertNotContains($noOptions->id, $queue);
        $this->assertNotContains($noCorrect->id, $queue);
    }

    public function test_no_quiz_when_only_signs_without_options(): void
    {
        Sign::create(['image_path' => 'signs/no-options.png']);

        $this->actingAs($this->user)->get('/quiz')
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', '出題できる問題が登録されていません。');
    }

    public function test_no_quiz_when_no_signs(): void
    {
        $this->actingAs($this->user)->get('/quiz')
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', '出題できる問題が登録されていません。');
    }
}
