<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProgress;
use App\Services\LearningStats;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * 学習の統計：習得数・連続学習日数（日本時間）・苦手な単語とまちがえた回数
 */
class LearningStatsTest extends TestCase
{
    use CreatesQuizData;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function stats(): LearningStats
    {
        return new LearningStats($this->user->id);
    }

    /** 日本時間の日時を作る */
    private function jst(string $datetime): CarbonImmutable
    {
        return CarbonImmutable::parse($datetime, LearningStats::TIMEZONE);
    }

    public function test_progress_counts(): void
    {
        $signs = collect(['A', 'B', 'C', 'D'])->map(fn ($w) => $this->createSign($w));
        UserProgress::create(['user_id' => $this->user->id, 'sign_id' => $signs[0]->id, 'status' => UserProgress::STATUS_MASTERED]);
        UserProgress::create(['user_id' => $this->user->id, 'sign_id' => $signs[1]->id, 'status' => UserProgress::STATUS_LEARNING]);

        $this->assertSame(['total' => 4, 'mastered' => 1, 'learning' => 1, 'unlearned' => 2], $this->stats()->progress());
    }

    public function test_streak_is_zero_without_answers(): void
    {
        $this->assertSame(0, $this->stats()->streakDays());
    }

    public function test_streak_counts_consecutive_days_up_to_today(): void
    {
        $sign = $this->createSign('A');
        $now = $this->jst('2026-12-12 10:00');
        foreach (['2026-12-12 09:00', '2026-12-11 20:00', '2026-12-10 08:00', '2026-12-08 08:00'] as $at) {
            $this->recordAnswer($this->user, $sign, true, $this->jst($at));
        }

        // 12/12・12/11・12/10 の3日（12/9 が空いているので 12/8 は数えない）
        $this->assertSame(3, $this->stats()->streakDays($now));
    }

    public function test_streak_continues_when_studied_yesterday_but_not_today(): void
    {
        $sign = $this->createSign('A');
        $this->recordAnswer($this->user, $sign, true, $this->jst('2026-12-11 21:00'));
        $this->recordAnswer($this->user, $sign, true, $this->jst('2026-12-10 21:00'));

        $this->assertSame(2, $this->stats()->streakDays($this->jst('2026-12-12 10:00')));
    }

    public function test_streak_is_broken_after_a_day_without_study(): void
    {
        $sign = $this->createSign('A');
        $this->recordAnswer($this->user, $sign, true, $this->jst('2026-12-10 21:00'));

        $this->assertSame(0, $this->stats()->streakDays($this->jst('2026-12-12 10:00')));
    }

    public function test_days_are_split_in_japan_time(): void
    {
        $sign = $this->createSign('A');
        // UTC では 12/11 だが、日本時間では 12/12 01:00（＝今日）
        $this->recordAnswer($this->user, $sign, true, CarbonImmutable::parse('2026-12-11 16:00', 'UTC'));
        // UTC では 12/11 14:00、日本時間では 12/11 23:00（＝昨日）
        $this->recordAnswer($this->user, $sign, true, CarbonImmutable::parse('2026-12-11 14:00', 'UTC'));

        $this->assertSame(2, $this->stats()->streakDays($this->jst('2026-12-12 10:00')));
    }

    public function test_weak_signs_with_miss_counts(): void
    {
        $a = $this->createSign('迷惑');
        $b = $this->createSign('簡単');
        $c = $this->createSign('利用');

        // 迷惑：2回まちがえ（直近も不正解）→ 苦手
        $this->recordAnswer($this->user, $a, false, now()->subMinutes(30));
        $this->recordAnswer($this->user, $a, false, now()->subMinutes(20));
        // 簡単：まちがえたが、直近は正解 → 苦手ではない
        $this->recordAnswer($this->user, $b, false, now()->subMinutes(30));
        $this->recordAnswer($this->user, $b, true, now()->subMinutes(10));
        // 利用：正解のあと、直近でまちがえ → 苦手（1回）
        $this->recordAnswer($this->user, $c, true, now()->subMinutes(30));
        $this->recordAnswer($this->user, $c, false, now()->subMinutes(5));

        $weak = $this->stats()->weakSigns();

        $this->assertSame([$a->id, $c->id], $weak->pluck('sign.id')->all(), 'まちがえた回数が多い順');
        $this->assertSame([2, 1], $weak->pluck('misses')->all());
        $this->assertCount(1, $this->stats()->weakSigns(1));
    }

    public function test_other_users_answers_are_not_counted(): void
    {
        $sign = $this->createSign('A');
        $other = User::factory()->create();
        $this->recordAnswer($other, $sign, false);

        $this->assertTrue($this->stats()->weakSigns()->isEmpty());
        $this->assertSame(0, $this->stats()->streakDays());
    }
}
