<?php

namespace App\View\Components;

use App\Models\QuizSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * 画面の下に固定するメニュー（ホーム／クイズ／進み具合／設定）
 *
 * 「クイズ」は、中断中のクイズがあれば再開へ、なければ新しく開始する。
 * （GET /quiz は中断中のデータを消して始め直すので、メニューからうっかり消さないようにする）
 */
class BottomNav extends Component
{
    public function __construct(public string $current = '')
    {
    }

    public function items(): array
    {
        $hasPausedQuiz = Auth::check()
            && QuizSession::where('user_id', Auth::id())->exists();

        return [
            ['key' => 'home', 'label' => 'ホーム', 'icon' => 'home', 'url' => route('home')],
            ['key' => 'quiz', 'label' => 'クイズ', 'icon' => 'quiz', 'url' => route($hasPausedQuiz ? 'quiz.resume' : 'quiz.start')],
            ['key' => 'progress', 'label' => '進み具合', 'icon' => 'chart', 'url' => route('progress.index')],
            ['key' => 'settings', 'label' => '設定', 'icon' => 'settings', 'url' => route('account.index')],
        ];
    }

    public function render(): View
    {
        return view('components.bottom-nav');
    }
}
