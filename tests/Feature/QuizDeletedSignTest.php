<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizSession;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * クイズの途中（中断中を含む）で管理者が単語を削除しても、エラーにならず次の問題へ進む
 */
class QuizDeletedSignTest extends TestCase
{
    use CreatesQuizData;
    use RefreshDatabase;

    private User $user;

    /** @var list<Sign> */
    private array $signs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->signs = array_map(fn ($w) => $this->createSign($w), ['ありがとう', '迷惑', '簡単', '名前']);
    }

    private function pauseAt(int $index, int $correct = 0): void
    {
        QuizSession::create([
            'user_id' => $this->user->id,
            'queue' => array_map(fn ($s) => $s->id, $this->signs),
            'current_index' => $index,
            'correct_count' => $correct,
        ]);
    }

    private function answerCurrent(bool $correct): void
    {
        $signId = session('quiz.queue')[session('quiz.index')];
        $option = QuizOption::where('sign_id', $signId)->where('is_correct', $correct)->firstOrFail();
        $this->post('/quiz/answer', ['option_id' => $option->id]);
    }

    public function test_resume_skips_deleted_current_sign(): void
    {
        $this->pauseAt(1, 1);
        $this->signs[1]->delete();   // 再開したときに出るはずだった「迷惑」を管理者が削除

        $this->actingAs($this->user)->get('/quiz/resume')->assertRedirect(route('quiz.question'));
        $response = $this->get('/quiz/question')->assertOk();

        $this->assertSame($this->signs[2]->id, $response->viewData('sign')->id, '次の「簡単」が出る');
        $response->assertSeeText('全3問中 2 / 3');
        $this->assertSame(1, session('quiz.correct'));
    }

    public function test_upcoming_deleted_sign_is_skipped_without_error(): void
    {
        $this->pauseAt(0);
        $this->signs[2]->delete();

        $this->actingAs($this->user)->get('/quiz/resume');
        for ($i = 0; $i < 3; $i++) {
            $this->get('/quiz/question')->assertOk();
            $this->answerCurrent(true);
            $this->get('/quiz/next');
        }

        $this->get('/quiz/result')->assertOk()->assertViewHas('total', 3)->assertViewHas('correct', 3);
    }

    public function test_sign_deleted_after_answering_is_removed_and_score_adjusted(): void
    {
        $this->pauseAt(0);
        $this->actingAs($this->user)->get('/quiz/resume');
        $this->answerCurrent(true);
        $this->assertSame(1, session('quiz.correct'));

        $this->signs[0]->delete();   // 答えたあとで、その単語が削除された

        $response = $this->get('/quiz/question')->assertOk();
        $this->assertSame($this->signs[1]->id, $response->viewData('sign')->id);
        $this->assertSame(0, session('quiz.correct'), '削除された問題の正解は数えない');
        $response->assertSeeText('全3問中 1 / 3')->assertDontSee('正解！');
    }

    public function test_answering_deleted_sign_goes_back_to_question(): void
    {
        $this->pauseAt(0);
        $this->actingAs($this->user)->get('/quiz/resume');
        $this->get('/quiz/question');
        $option = QuizOption::where('sign_id', $this->signs[0]->id)->where('is_correct', true)->firstOrFail();

        $this->signs[0]->delete();

        $this->post('/quiz/answer', ['option_id' => $option->id])->assertRedirect();
        $this->get('/quiz/question')->assertOk();
        $this->assertSame($this->signs[1]->id, session('quiz.queue')[session('quiz.index')]);
    }

    public function test_all_remaining_deleted_goes_home(): void
    {
        $this->pauseAt(0);
        foreach ($this->signs as $sign) {
            $sign->delete();
        }

        $this->actingAs($this->user)->get('/quiz/resume');
        $this->get('/quiz/question')->assertRedirect(route('home'));

        $this->assertNull(session('quiz.queue'));
        $this->assertSame(0, QuizSession::count());
    }

    public function test_finished_questions_are_kept_when_later_ones_deleted(): void
    {
        $this->pauseAt(2, 2);
        $this->signs[2]->delete();
        $this->signs[3]->delete();

        $this->actingAs($this->user)->get('/quiz/resume');
        $this->get('/quiz/question')->assertRedirect(route('quiz.result'));
        $this->get('/quiz/result')->assertOk()->assertViewHas('total', 2)->assertViewHas('correct', 2);
    }
}
