<?php

namespace Tests\Concerns;

use App\Models\QuizOption;
use App\Models\QuizResult;
use App\Models\Sign;
use App\Models\SignWord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * テスト用のデータ作成（単語・選択肢・回答の記録）
 */
trait CreatesQuizData
{
    /** 4択の選択肢（1つ目が正解）付きの単語を作る */
    protected function createSign(string $word, ?string $image = null): Sign
    {
        $sign = Sign::create(['image_path' => $image ?? 'signs/'.md5($word).'.png']);
        SignWord::create(['sign_id' => $sign->id, 'word' => $word]);
        foreach ([$word, "{$word}はずれA", "{$word}はずれB", "{$word}はずれC"] as $index => $optionWord) {
            QuizOption::create(['sign_id' => $sign->id, 'word' => $optionWord, 'is_correct' => $index === 0]);
        }

        return $sign;
    }

    /** 回答の記録を作る（日時を指定できる） */
    protected function recordAnswer(User $user, Sign $sign, bool $isCorrect, ?CarbonInterface $at = null): QuizResult
    {
        return QuizResult::create([
            'user_id' => $user->id,
            'sign_id' => $sign->id,
            'is_correct' => $isCorrect,
            'answered_at' => CarbonImmutable::instance($at ?? now())->utc(), // アプリと同じく UTC で保存する
        ]);
    }
}
