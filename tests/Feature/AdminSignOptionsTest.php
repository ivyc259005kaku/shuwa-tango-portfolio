<?php

namespace Tests\Feature;

use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 管理画面：クイズの選択肢4つと正解は必須
 */
class AdminSignOptionsTest extends TestCase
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

    private function store(array $overrides): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->post('/admin/words', array_merge([
            'image' => UploadedFile::fake()->image('sign.png', 800, 800),
            'words' => ['ありがとう'],
            'options' => ['ありがとう', 'すみません', 'こんにちは', 'さようなら'],
            'correct_option' => 2,
        ], $overrides));
    }

    public function test_four_options_with_correct_answer_are_saved(): void
    {
        $this->store([])->assertSessionHasNoErrors();

        $options = Sign::firstOrFail()->quizOptions()->orderBy('id')->get();
        $this->assertSame(['ありがとう', 'すみません', 'こんにちは', 'さようなら'], $options->pluck('word')->all());
        $this->assertSame([false, false, true, false], $options->pluck('is_correct')->all());
    }

    public function test_options_are_required(): void
    {
        $this->store(['options' => null])->assertSessionHasErrors('options');
        $this->assertSame(0, Sign::count());
    }

    public function test_fewer_than_four_options_are_rejected(): void
    {
        $this->store(['options' => ['ありがとう', 'すみません', 'こんにちは']])->assertSessionHasErrors('options');
        $this->assertSame(0, Sign::count());
    }

    public function test_blank_option_is_rejected(): void
    {
        $this->store(['options' => ['ありがとう', 'すみません', '', 'さようなら']])->assertSessionHasErrors('options.2');
        $this->assertSame(0, Sign::count());
    }

    public function test_duplicate_options_are_rejected(): void
    {
        $this->store(['options' => ['ありがとう', 'ありがとう', 'こんにちは', 'さようなら']])->assertSessionHasErrors('options.0');
        $this->assertSame(0, Sign::count());
    }

    public function test_correct_option_is_required_and_must_be_0_to_3(): void
    {
        $this->store(['correct_option' => null])->assertSessionHasErrors('correct_option');
        $this->store(['correct_option' => 4])->assertSessionHasErrors('correct_option');
        $this->store(['correct_option' => -1])->assertSessionHasErrors('correct_option');
        $this->assertSame(0, Sign::count());
    }

    public function test_update_also_requires_four_options(): void
    {
        $this->store([])->assertSessionHasNoErrors();
        $sign = Sign::firstOrFail();

        $this->actingAs($this->admin)->put("/admin/words/{$sign->id}", [
            'words' => ['ありがとう'],
            'options' => ['ありがとう', '', '', ''],
            'correct_option' => 0,
        ])->assertSessionHasErrors('options.1');

        // 元の選択肢は残っている
        $this->assertCount(4, $sign->quizOptions()->get());
    }

    public function test_error_message_is_in_japanese(): void
    {
        $this->store(['options' => ['ありがとう', 'すみません', 'こんにちは']])
            ->assertSessionHasErrors(['options' => 'クイズの選択肢は4個すべて入力してください。']);

        $this->store(['options' => ['ありがとう', 'ありがとう', 'こんにちは', 'さようなら']])
            ->assertSessionHasErrors(['options.0' => 'クイズの選択肢に同じ語が入っています。']);
    }
}
