<?php

namespace Tests\Feature;

use App\Models\QuizOption;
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
