<?php

namespace App\Http\Controllers;

use App\Models\QuizSession;
use App\Services\LearningStats;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** ホームに表示する苦手な単語の数（2列×2段） */
    private const WEAK_SIGNS_ON_HOME = 4;

    /**
     * ホーム画面：進み具合・中断中のクイズ・苦手な単語
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $stats = new LearningStats($userId);

        $pausedQuiz = QuizSession::where('user_id', $userId)->first();

        return view('home.index', [
            'hasPausedQuiz' => $pausedQuiz !== null,
            // 「続きから（3 / 8問）」：次に解く問題の番号と、全体の問題数
            'pausedNext' => $pausedQuiz ? $pausedQuiz->current_index + 1 : null,
            'pausedTotal' => $pausedQuiz ? count($pausedQuiz->queue) : null,
            'progress' => $stats->progress(),
            'streakDays' => $stats->streakDays(),
            'weakSigns' => $stats->weakSigns(self::WEAK_SIGNS_ON_HOME),
        ]);
    }
}
