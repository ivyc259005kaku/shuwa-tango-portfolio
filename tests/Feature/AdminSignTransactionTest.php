<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * ⑧ 単語の登録・更新・削除：途中で失敗しても中途半端な状態が残らないこと
 */
class AdminSignTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::factory()->create();
        $this->admin->role = 'admin';
        $this->admin->save();
    }

    private function createSign(): Sign
    {
        $this->actingAs($this->admin)->post('/admin/words', [
            'image' => UploadedFile::fake()->image('old.png', 800, 800),
            'words' => ['ありがとう'],
            'options' => ['ありがとう', 'すみません', 'こんにちは', 'さようなら'],
            'correct_option' => 0,
        ])->assertSessionHasNoErrors();

        return Sign::with(['words', 'quizOptions'])->firstOrFail();
    }

    /** 選択肢の保存で必ず失敗するようにする */
    private function failOnQuizOptionSave(): void
    {
        QuizOption::creating(fn () => throw new RuntimeException('テスト用のエラー'));
    }

    public function test_update_replaces_image_and_deletes_old_one(): void
    {
        $sign = $this->createSign();
        $oldPath = $sign->image_path;

        $this->actingAs($this->admin)->put("/admin/words/{$sign->id}", [
            'image' => UploadedFile::fake()->image('new.png', 800, 800),
            'words' => ['ありがとう', '感謝'],
            'options' => ['ありがとう', 'すみません', 'こんにちは', 'さようなら'],
            'correct_option' => 0,
        ])->assertRedirect(route('admin.words'));

        $sign->refresh();
        $this->assertNotSame($oldPath, $sign->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($sign->image_path);
        $this->assertSame(['ありがとう', '感謝'], $sign->words()->pluck('word')->all());
    }

    public function test_failed_store_leaves_no_records_and_no_image(): void
    {
        $this->failOnQuizOptionSave();
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->admin)->post('/admin/words', [
                'image' => UploadedFile::fake()->image('a.png', 800, 800),
                'words' => ['ありがとう'],
                'options' => ['ありがとう', 'すみません', 'こんにちは', 'さようなら'],
                'correct_option' => 0,
            ]);
            $this->fail('例外が発生するはず');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseCount('signs', 0);
        $this->assertDatabaseCount('sign_words', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_failed_update_keeps_old_data_and_old_image(): void
    {
        $sign = $this->createSign();
        $oldPath = $sign->image_path;

        $this->failOnQuizOptionSave();
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->admin)->put("/admin/words/{$sign->id}", [
                'image' => UploadedFile::fake()->image('new.png', 800, 800),
                'words' => ['変更後'],
                'options' => ['変更後', 'すみません', 'こんにちは', 'さようなら'],
                'correct_option' => 0,
            ]);
            $this->fail('例外が発生するはず');
        } catch (RuntimeException) {
        }

        $sign->refresh();
        // DBは元のまま（単語も選択肢も消えていない）
        $this->assertSame($oldPath, $sign->image_path);
        $this->assertSame(['ありがとう'], $sign->words()->pluck('word')->all());
        $this->assertCount(4, $sign->quizOptions()->get());
        // 古い画像は残り、新しい画像は残らない
        $this->assertSame([$oldPath], Storage::disk('public')->allFiles());
    }

    public function test_destroy_deletes_records_and_image(): void
    {
        $sign = $this->createSign();

        $this->actingAs($this->admin)->delete("/admin/words/{$sign->id}")
            ->assertRedirect(route('admin.words'));

        $this->assertDatabaseCount('signs', 0);
        $this->assertDatabaseCount('quiz_options', 0);
        Storage::disk('public')->assertMissing($sign->image_path);
    }
}
