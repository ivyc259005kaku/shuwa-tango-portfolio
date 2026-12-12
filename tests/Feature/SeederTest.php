<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizResult;
use App\Models\Sign;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\SignSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * SignSeeder（signs.json → 単語・選択肢・画像）と AdminUserSeeder（.env → 管理者）
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    private array $checked;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $json = json_decode(file_get_contents(SignSeeder::$dataDir.'/signs.json'), true);
        $this->checked = array_values(array_filter($json, fn ($e) => ($e['checked'] ?? false) === true));
    }

    public function test_sign_seeder_registers_all_checked_signs(): void
    {
        $this->seed(SignSeeder::class);

        $this->assertSame(count($this->checked), Sign::count());

        foreach ($this->checked as $entry) {
            $sign = Sign::where('image_path', "signs/{$entry['id']}.png")->firstOrFail();

            $this->assertSame(SignSeeder::SOURCE, $sign->source);
            $this->assertSame($entry['words'], $sign->words()->orderBy('id')->pluck('word')->all());
            Storage::disk('public')->assertExists($sign->image_path);

            // 選択肢は4つ、正解は signs.json の correct が指すもの1つだけ
            $options = $sign->quizOptions()->orderBy('id')->get();
            $this->assertSame($entry['options'], $options->pluck('word')->all());
            $this->assertSame([$entry['options'][$entry['correct']]], $options->where('is_correct', true)->pluck('word')->values()->all());
        }
    }

    public function test_sign_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(SignSeeder::class);
        $this->seed(SignSeeder::class);

        $this->assertSame(count($this->checked), Sign::count());
        $this->assertSame(count($this->checked) * 4, QuizOption::count());
    }

    public function test_seeded_signs_can_be_used_in_quiz(): void
    {
        $this->seed(SignSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/quiz')->assertRedirect(route('quiz.question'));
        $this->assertCount(min(10, count($this->checked)), session('quiz.queue'));
        $this->actingAs($user)->get('/quiz/question')->assertOk();
    }

    public function test_sign_seeder_stops_when_image_is_missing(): void
    {
        $dir = sys_get_temp_dir().'/sign-seeder-test-'.uniqid();
        mkdir($dir.'/images', 0777, true);
        file_put_contents($dir.'/signs.json', json_encode([[
            'id' => '99', 'words' => ['テスト'], 'options' => ['A', 'B', 'C', 'D'], 'correct' => 0, 'checked' => true,
        ]]));

        $original = SignSeeder::$dataDir;
        SignSeeder::$dataDir = $dir;

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('画像 data/images/99.png がありません');
            $this->seed(SignSeeder::class);
        } finally {
            SignSeeder::$dataDir = $original;
            $this->assertSame(0, Sign::count());
        }
    }

    /** テスト用の signs.json と画像を一時フォルダに作り、そのフォルダで SignSeeder を実行する */
    private function seedWith(array $entries): void
    {
        $dir = sys_get_temp_dir().'/sign-seeder-test-'.uniqid();
        mkdir($dir.'/images', 0777, true);
        foreach ($entries as $entry) {
            file_put_contents($dir."/images/{$entry['id']}.png", 'png');
        }
        file_put_contents($dir.'/signs.json', json_encode($entries));

        $original = SignSeeder::$dataDir;
        SignSeeder::$dataDir = $dir;
        try {
            $this->seed(SignSeeder::class);
        } finally {
            SignSeeder::$dataDir = $original;
        }
    }

    private function entry(string $id, string $word, array $options): array
    {
        return ['id' => $id, 'words' => [$word], 'options' => $options, 'correct' => 0, 'checked' => true];
    }

    public function test_rerun_keeps_unchanged_options_and_chosen_answers(): void
    {
        $entries = [$this->entry('01', 'ありがとう', ['ありがとう', 'すみません', 'こんにちは', 'お願い'])];
        $this->seedWith($entries);

        $sign = Sign::firstOrFail();
        $wrong = $sign->quizOptions()->where('word', 'すみません')->firstOrFail();
        $user = User::factory()->create();
        $result = QuizResult::create(['user_id' => $user->id, 'sign_id' => $sign->id, 'quiz_option_id' => $wrong->id, 'is_correct' => false, 'answered_at' => now()]);
        $optionIds = $sign->quizOptions()->orderBy('id')->pluck('id')->all();

        // 単語を追加して再実行しても、既存の単語の選択肢は作り直さない
        $entries[] = $this->entry('09', '名前', ['名前', 'お金', '自分', '好き']);
        $this->seedWith($entries);

        $this->assertSame(2, Sign::count());
        $this->assertSame($optionIds, $sign->quizOptions()->orderBy('id')->pluck('id')->all());
        $this->assertSame($wrong->id, $result->fresh()->quiz_option_id, '「あなたの答え」が消えない');
    }

    public function test_rerun_updates_changed_options(): void
    {
        $this->seedWith([$this->entry('01', 'ありがとう', ['ありがとう', 'すみません', 'こんにちは', 'お願い'])]);
        $this->seedWith([$this->entry('01', 'ありがとう', ['ありがとう', 'すみません', 'こんにちは', 'さようなら'])]);

        $this->assertSame(['ありがとう', 'すみません', 'こんにちは', 'さようなら'], Sign::firstOrFail()->quizOptions()->orderBy('id')->pluck('word')->all());
    }

    public function test_replacing_word_with_history_stops_before_changes(): void
    {
        $this->seedWith([$this->entry('07', '（お金が）安い', ['（お金が）安い', '落ちる', '拾う', '持っていく'])]);
        $sign = Sign::firstOrFail();
        QuizResult::create(['user_id' => User::factory()->create()->id, 'sign_id' => $sign->id, 'is_correct' => true, 'answered_at' => now()]);

        try {
            $this->seedWith([$this->entry('07', '茶', ['茶', '水', 'コーヒー', '牛乳'])]);
            $this->fail('止まるはず');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('先に「（お金が）安い」を削除してから実行してください', $e->getMessage());
        }

        $this->assertSame(['（お金が）安い'], $sign->words()->pluck('word')->all(), 'DBは変わっていない');
    }

    public function test_replacing_word_without_history_is_allowed(): void
    {
        $this->seedWith([$this->entry('07', '（お金が）安い', ['（お金が）安い', '落ちる', '拾う', '持っていく'])]);
        $this->seedWith([$this->entry('07', '茶', ['茶', '水', 'コーヒー', '牛乳'])]);

        $this->assertSame(['茶'], Sign::firstOrFail()->words()->pluck('word')->all());
    }

    public function test_admin_seeder_creates_admin_from_config(): void
    {
        config(['admin.email' => 'admin@example.com', 'admin.password' => 'secret-password-123']);

        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'secret-password-123'])
            ->assertRedirect(route('admin.words'));
    }

    public function test_admin_seeder_stops_when_env_is_empty(): void
    {
        config(['admin.email' => null, 'admin.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_EMAIL と ADMIN_PASSWORD を設定');
        $this->seed(AdminUserSeeder::class);
    }

    public function test_admin_seeder_rejects_short_password(): void
    {
        config(['admin.email' => 'admin@example.com', 'admin.password' => 'short']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('8文字以上');
        $this->seed(AdminUserSeeder::class);
    }
}
