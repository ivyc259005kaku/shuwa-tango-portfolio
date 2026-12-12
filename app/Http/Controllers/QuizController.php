<?php

namespace App\Http\Controllers;

use App\Models\QuizResult;
use App\Models\QuizSession;
use App\Models\Sign;
use App\Models\UserProgress;
use Illuminate\Http\Request;

/**
 * 4択クイズ
 *
 * 進行状況は session に持つ：
 *   quiz.queue        出題順（sign_id の配列）
 *   quiz.index        今の問題の番号（0から）
 *   quiz.correct      正解数
 *   quiz.option_order 今の問題の選択肢の表示順（['index' => 番号, 'ids' => [...]]）。回答の前後で並びを変えないため
 *   quiz.last_answer  今の問題への回答（['index' => 番号, 'option_id' => ..., 'is_correct' => ...]）。
 *                     同じ問題に2回答えても記録・採点しない（再読み込み・戻るによる二重回答の防止）
 */
class QuizController extends Controller
{
    /** 1回のクイズの出題数（登録されている単語がこれより少ないときは、その数だけ出題する） */
    public const QUESTION_COUNT = 10;

    private const STATE_KEYS = ['quiz.queue', 'quiz.index', 'quiz.correct', 'quiz.option_order', 'quiz.last_answer'];

    /**
     * クイズ開始：登録済みのイラストをシャッフルして、最大 QUESTION_COUNT 問の出題順をセッションに保存
     * 既に中断中のクイズがある場合は削除してから新規開始する
     */
    public function start(Request $request)
    {
        // take() は件数が足りないときは「あるだけ全部」を返すので、
        // 単語が10語より少なければ、その数だけの出題になる（同じ単語は2回出ない）
        // 正解の選択肢がない単語は答えられないので出題しない
        $signIds = Sign::whereHas('quizOptions', fn ($query) => $query->where('is_correct', true))
            ->pluck('id')->shuffle()->take(self::QUESTION_COUNT)->values()->all();

        if (empty($signIds)) {
            return redirect()->route('home')->with('error', '出題できる問題が登録されていません。');
        }

        // 中断中のクイズがあれば破棄して新規開始
        QuizSession::where('user_id', $request->user()->id)->delete();

        $this->beginQuiz($request, $signIds, 0, 0);

        return redirect()->route('quiz.question');
    }

    /**
     * 中断中のクイズを再開する
     */
    public function resume(Request $request)
    {
        $quizSession = QuizSession::where('user_id', $request->user()->id)->first();

        if (! $quizSession) {
            return redirect()->route('home')->with('error', '中断中の問題はありません。');
        }

        $this->beginQuiz($request, $quizSession->queue, $quizSession->current_index, $quizSession->correct_count);

        return redirect()->route('quiz.question');
    }

    /**
     * 中断する：現在の進行状況をDBに保存し、ホームへ戻る
     * 回答済みの問題で中断したときは、次の問題から再開する（同じ問題を2回解かないように）
     */
    public function pause(Request $request)
    {
        [$queue, $index] = $this->currentState($request);

        if ($queue !== null && $this->isAnswered($request, $index)) {
            $index++;

            // 最後の問題に答えたあとで中断したときは、結果画面へ進む
            if ($index >= count($queue)) {
                $request->session()->put('quiz.index', $index);
                $request->session()->forget(['quiz.option_order', 'quiz.last_answer']);

                return redirect()->route('quiz.result');
            }
        }

        if ($queue !== null && $index < count($queue)) {
            QuizSession::updateOrCreate(
                ['user_id' => $request->user()->id],
                [
                    'queue' => $queue,
                    'current_index' => $index,
                    'correct_count' => $request->session()->get('quiz.correct', 0),
                ]
            );
        }

        $request->session()->forget(self::STATE_KEYS);

        return redirect()->route('home')->with('status', '問題を中断しました。続きから再開できます。');
    }

    /**
     * 問題表示（回答済みなら、回答後の画面を表示する）
     */
    public function question(Request $request)
    {
        // 出題順のうち、管理者が削除した単語は飛ばす（中断・再開をはさんだ場合など）
        if ($this->removeDeletedSigns($request) === 'empty') {
            return redirect()->route('home')->with('error', '出題できる問題がなくなりました。新しく始めてください。');
        }

        [$queue, $index] = $this->currentState($request);

        if ($queue === null) {
            return redirect()->route('quiz.start');
        }

        if ($index >= count($queue)) {
            return redirect()->route('quiz.result');
        }

        $sign = Sign::with('quizOptions')->findOrFail($queue[$index]);
        $options = $this->orderedOptions($request, $sign, $index);

        $view = [
            'sign' => $sign,
            'options' => $options,
            'current' => $index + 1,
            'total' => count($queue),
        ];

        if ($this->isAnswered($request, $index)) {
            $answer = $request->session()->get('quiz.last_answer');

            return view('quiz.answer', $view + [
                'selectedId' => $answer['option_id'],
                'isCorrect' => $answer['is_correct'],
                'correctWord' => optional($sign->quizOptions->firstWhere('is_correct', true))->word,
                'isLast' => ($index + 1) >= count($queue),
            ]);
        }

        return view('quiz.question', $view);
    }

    /**
     * 回答受付：結果をquiz_resultsに記録し、user_progressを更新して、回答後の画面へ
     */
    public function answer(Request $request)
    {
        $validated = $request->validate([
            'option_id' => ['required', 'integer', 'exists:quiz_options,id'],
        ]);

        // 答えようとした問題の単語が削除されていたら、問題の画面へ戻す（そこで飛ばす）
        if ($this->removeDeletedSigns($request) !== 'unchanged') {
            return redirect()->route('quiz.question');
        }

        [$queue, $index] = $this->currentState($request);

        if ($queue === null || $index >= count($queue)) {
            return redirect()->route('quiz.start');
        }

        // すでに答えた問題（再読み込み・戻るなど）は、記録も採点もしない
        if ($this->isAnswered($request, $index)) {
            return redirect()->route('quiz.question');
        }

        $signId = $queue[$index];
        $sign = Sign::with('quizOptions')->findOrFail($signId);
        $selectedOption = $sign->quizOptions->firstWhere('id', (int) $validated['option_id']);

        if (! $selectedOption) {
            abort(400, '不正な回答です。');
        }

        $isCorrect = (bool) $selectedOption->is_correct;

        QuizResult::create([
            'user_id' => $request->user()->id,
            'sign_id' => $signId,
            'quiz_option_id' => $selectedOption->id,
            'is_correct' => $isCorrect,
            'answered_at' => now(),
        ]);

        UserProgress::updateOrCreate(
            ['user_id' => $request->user()->id, 'sign_id' => $signId],
            ['status' => $isCorrect ? UserProgress::STATUS_MASTERED : UserProgress::STATUS_LEARNING]
        );

        if ($isCorrect) {
            $request->session()->put('quiz.correct', $request->session()->get('quiz.correct', 0) + 1);
        }

        $request->session()->put('quiz.last_answer', [
            'index' => $index,
            'option_id' => $selectedOption->id,
            'is_correct' => $isCorrect,
        ]);

        // 回答後の画面は GET で表示する（再読み込みしても回答が再送されないように）
        return redirect()->route('quiz.question');
    }

    /**
     * 次の問題へ進む（答えていない問題は飛ばせない）
     */
    public function next(Request $request)
    {
        [$queue, $index] = $this->currentState($request);

        if ($queue === null) {
            return redirect()->route('quiz.start');
        }

        if ($index < count($queue) && ! $this->isAnswered($request, $index)) {
            return redirect()->route('quiz.question');
        }

        $nextIndex = $index + 1;
        $request->session()->put('quiz.index', $nextIndex);
        $request->session()->forget(['quiz.option_order', 'quiz.last_answer']);

        if ($nextIndex >= count($queue)) {
            return redirect()->route('quiz.result');
        }

        return redirect()->route('quiz.question');
    }

    /**
     * 結果表示：点数と、まちがえた単語（あなたの答え）
     * 再読み込みしても同じ結果を表示できるよう、最後の結果を quiz.last_result に残す
     */
    public function result(Request $request)
    {
        $queue = $request->session()->get('quiz.queue');

        if ($queue !== null) {
            $request->session()->put('quiz.last_result', [
                'queue' => $queue,
                'correct' => $request->session()->get('quiz.correct', 0),
            ]);

            // 結果表示後はクイズセッション情報をクリア
            $request->session()->forget(self::STATE_KEYS);

            // 最後まで終えたので中断データがあれば削除
            QuizSession::where('user_id', $request->user()->id)->delete();
        }

        $last = $request->session()->get('quiz.last_result');

        if ($last === null) {
            return redirect()->route('home');
        }

        $mistakes = $this->mistakes($request->user()->id, $last['queue']);

        // 「まちがえた◯語を復習」で使う。利用者から ID を受け取らず、サーバー側に残しておく
        $request->session()->put('quiz.review_ids', $mistakes->pluck('sign.id')->all());

        return view('quiz.result', [
            'total' => count($last['queue']),
            'correct' => $last['correct'],
            'mistakes' => $mistakes,
        ]);
    }

    /**
     * まちがえた単語だけで、もう一度クイズをする
     */
    public function review(Request $request)
    {
        $reviewIds = $request->session()->get('quiz.review_ids', []);

        // 今も出題できる単語だけ（管理者が削除・編集している場合に備える）
        $signIds = Sign::whereIn('id', $reviewIds)
            ->whereHas('quizOptions', fn ($query) => $query->where('is_correct', true))
            ->pluck('id')->shuffle()->values()->all();

        if (empty($signIds)) {
            return redirect()->route('home')->with('error', '復習する単語がありません。');
        }

        QuizSession::where('user_id', $request->user()->id)->delete();
        $request->session()->forget(['quiz.review_ids', 'quiz.last_result']);
        $this->beginQuiz($request, $signIds, 0, 0);

        return redirect()->route('quiz.question');
    }

    /**
     * 出題した単語のうち、まちがえたもの（その単語への最新の回答が不正解）と、選んだ答え
     */
    private function mistakes(int $userId, array $queue)
    {
        $latest = QuizResult::with('quizOption')
            ->where('user_id', $userId)
            ->whereIn('sign_id', $queue)
            ->orderByDesc('answered_at')
            ->orderByDesc('id')
            ->get()
            ->unique('sign_id')
            ->keyBy('sign_id');

        $signs = Sign::with(['words', 'quizOptions'])->whereIn('id', $queue)->get()->keyBy('id');

        return collect($queue)
            ->filter(fn ($signId) => $signs->has($signId) && $latest->has($signId) && ! $latest[$signId]->is_correct)
            ->map(fn ($signId) => [
                'sign' => $signs[$signId],
                'chosen' => $latest[$signId]->quizOption?->word,
            ])
            ->values();
    }

    /**
     * 現在のクイズ進行状況をセッションから取得
     */
    private function currentState(Request $request): array
    {
        $queue = $request->session()->get('quiz.queue');
        $index = $request->session()->get('quiz.index');

        if ($queue === null || $index === null) {
            return [null, null];
        }

        return [$queue, $index];
    }

    /**
     * 出題順から、削除された（または正解の選択肢がなくなった）単語を取り除く
     *
     * - 取り除くのは「今の問題」と「これから出る問題」だけ。答え終わった問題は、正解数と合うように残す
     *   （結果画面のまちがえた単語の一覧では、削除された単語は表示しない）
     * - 今の問題に答えたあとで単語が削除された場合は、その問題も取り除き、正解数からも引く
     *   （回答の記録も単語といっしょに削除されているため）
     *
     * @return string 'unchanged'（変更なし）/ 'changed'（取り除いた）/ 'empty'（出題できる問題がなくなった）
     */
    private function removeDeletedSigns(Request $request): string
    {
        [$queue, $index] = $this->currentState($request);

        if ($queue === null || $index >= count($queue)) {
            return 'unchanged';
        }

        $playable = Sign::whereIn('id', $queue)
            ->whereHas('quizOptions', fn ($query) => $query->where('is_correct', true))
            ->pluck('id')
            ->flip();

        $upcoming = array_slice($queue, $index);
        $remaining = array_values(array_filter($upcoming, fn ($id) => $playable->has($id)));

        if (count($remaining) === count($upcoming)) {
            return 'unchanged';
        }

        // 今の問題が取り除かれる場合、その問題への回答・選択肢の並びは使えない
        if (! $playable->has($queue[$index])) {
            $answer = $request->session()->get('quiz.last_answer');
            if ($this->isAnswered($request, $index) && $answer['is_correct']) {
                $request->session()->put('quiz.correct', max(0, $request->session()->get('quiz.correct', 0) - 1));
            }
            $request->session()->forget(['quiz.option_order', 'quiz.last_answer']);
        }

        $newQueue = array_merge(array_slice($queue, 0, $index), $remaining);

        if (empty($newQueue)) {
            $request->session()->forget(self::STATE_KEYS);
            QuizSession::where('user_id', $request->user()->id)->delete();

            return 'empty';
        }

        $request->session()->put('quiz.queue', $newQueue);

        return 'changed';
    }

    /**
     * クイズの進行状況を session に入れる（前のクイズの回答・表示順は消す）
     */
    private function beginQuiz(Request $request, array $queue, int $index, int $correct): void
    {
        $request->session()->forget(self::STATE_KEYS);
        $request->session()->put('quiz.queue', $queue);
        $request->session()->put('quiz.index', $index);
        $request->session()->put('quiz.correct', $correct);
    }

    /**
     * 今の問題に回答済みか
     */
    private function isAnswered(Request $request, ?int $index): bool
    {
        $answer = $request->session()->get('quiz.last_answer');

        return $index !== null && is_array($answer) && $answer['index'] === $index;
    }

    /**
     * 選択肢を表示順に並べる。順番は問題ごとに1回だけシャッフルして session に保存し、
     * 再読み込みや回答後の画面でも同じ並びにする
     */
    private function orderedOptions(Request $request, Sign $sign, int $index)
    {
        $saved = $request->session()->get('quiz.option_order');
        $currentIds = $sign->quizOptions->pluck('id')->sort()->values()->all();

        $isValid = is_array($saved)
            && $saved['index'] === $index
            && collect($saved['ids'])->sort()->values()->all() === $currentIds;

        if (! $isValid) {
            $saved = ['index' => $index, 'ids' => $sign->quizOptions->pluck('id')->shuffle()->values()->all()];
            $request->session()->put('quiz.option_order', $saved);
        }

        $byId = $sign->quizOptions->keyBy('id');

        return collect($saved['ids'])->map(fn ($id) => $byId[$id])->values();
    }
}
