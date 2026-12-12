<?php

namespace App\Services;

use App\Models\QuizResult;
use App\Models\Sign;
use App\Models\UserProgress;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * 1人の利用者の学習の統計（ホームと学習進捗の画面で使う）
 *
 * - 習得・学習中・未学習の数：user_progress の status（正解で「習得済み」、不正解で「学習中」）
 * - 連続学習日数：quiz_results の answered_at（日付は日本時間で区切る。DBの時刻はUTCのまま）
 * - 苦手な単語：各単語の直近の回答が不正解のもの（授業版と同じ定義）と、その単語をまちがえた回数
 */
class LearningStats
{
    /** 「今日」「昨日」を判断するときのタイムゾーン（利用者は日本にいる前提） */
    public const TIMEZONE = 'Asia/Tokyo';

    public function __construct(private readonly int $userId)
    {
    }

    /**
     * @return array{total: int, mastered: int, learning: int, unlearned: int}
     */
    public function progress(): array
    {
        $total = Sign::count();

        $counts = UserProgress::where('user_id', $this->userId)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $mastered = (int) ($counts[UserProgress::STATUS_MASTERED] ?? 0);
        $learning = (int) ($counts[UserProgress::STATUS_LEARNING] ?? 0);

        return [
            'total' => $total,
            'mastered' => $mastered,
            'learning' => $learning,
            'unlearned' => max($total - $mastered - $learning, 0),
        ];
    }

    /**
     * 連続学習日数。今日か昨日に学習していれば、そこから1日ずつさかのぼって数える。
     * どちらにも学習していなければ 0（＝途切れた）。
     */
    public function streakDays(?CarbonInterface $now = null): int
    {
        $today = CarbonImmutable::instance($now ?? now())->setTimezone(self::TIMEZONE)->startOfDay();

        $studyDays = QuizResult::where('user_id', $this->userId)
            ->where('answered_at', '>=', $today->subDays(366)->utc())
            ->pluck('answered_at')
            ->map(fn ($at) => CarbonImmutable::parse($at)->setTimezone(self::TIMEZONE)->toDateString())
            ->unique()
            ->flip();

        $day = match (true) {
            $studyDays->has($today->toDateString()) => $today,
            $studyDays->has($today->subDay()->toDateString()) => $today->subDay(),
            default => null,
        };

        $streak = 0;
        while ($day !== null && $studyDays->has($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }

    /**
     * 苦手な単語（直近の回答が不正解のもの）。まちがえた回数が多い順。
     *
     * @return Collection<int, array{sign: Sign, misses: int}>
     */
    public function weakSigns(?int $limit = null): Collection
    {
        $results = QuizResult::where('user_id', $this->userId)
            ->orderBy('answered_at')
            ->orderBy('id')
            ->get(['sign_id', 'is_correct', 'answered_at']);

        $bySign = $results->groupBy('sign_id');

        $weak = $bySign
            ->filter(fn ($signResults) => ! $signResults->last()->is_correct)
            ->map(fn ($signResults) => [
                'misses' => $signResults->where('is_correct', false)->count(),
                'last' => $signResults->last()->answered_at,
            ])
            ->sortBy([['misses', 'desc'], ['last', 'desc']]);

        if ($limit !== null) {
            $weak = $weak->take($limit);
        }

        $signs = Sign::with('words')->whereIn('id', $weak->keys())->get()->keyBy('id');

        return $weak
            ->filter(fn ($_, $signId) => $signs->has($signId))
            ->map(fn ($row, $signId) => ['sign' => $signs[$signId], 'misses' => $row['misses']])
            ->values();
    }
}
