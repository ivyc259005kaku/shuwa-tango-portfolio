<?php

namespace Tests\Feature;

use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesQuizData;
use Tests\TestCase;

/**
 * 画像のURLに更新日時（?v=）を付け、画像を作り直したらブラウザが新しい画像を読み込むようにする
 */
class ImageUrlTest extends TestCase
{
    use CreatesQuizData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function putImage(string $path, int $mtime): void
    {
        Storage::disk('public')->put($path, 'png');
        touch(Storage::disk('public')->path($path), $mtime);
        clearstatcache();
    }

    public function test_url_has_file_modified_time(): void
    {
        $this->putImage('signs/07.png', 1765500000);
        $sign = $this->createSign('茶', 'signs/07.png');

        $this->assertSame(asset('storage/signs/07.png').'?v=1765500000', $sign->imageUrl());
    }

    public function test_url_changes_when_image_is_remade(): void
    {
        $this->putImage('signs/07.png', 1765500000);
        $sign = $this->createSign('茶', 'signs/07.png');
        $before = $sign->imageUrl();

        // 同じファイル名で画像を作り直した（シーダーの再実行など）
        $this->putImage('signs/07.png', 1765600000);

        $this->assertNotSame($before, $sign->imageUrl());
        $this->assertStringEndsWith('?v=1765600000', $sign->imageUrl());
    }

    public function test_missing_file_has_no_version(): void
    {
        $sign = $this->createSign('ない', 'signs/missing.png');

        $this->assertSame(asset('storage/signs/missing.png'), $sign->imageUrl());
    }

    public function test_screens_use_versioned_urls(): void
    {
        $this->putImage('signs/01.png', 1765500000);
        $this->putImage('signs/07.png', 1765500001);
        $this->createSign('ありがとう', 'signs/01.png');
        $tea = $this->createSign('茶', 'signs/07.png');

        $arigatou = 'src="'.asset('storage/signs/01.png').'?v=1765500000"';

        // ログイン画面の上部
        $this->get('/login')->assertOk()->assertSee($arigatou, false);

        // 管理画面（ヘッダーのロゴと単語の一覧）
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get('/admin/words')
            ->assertOk()
            ->assertSee($arigatou, false)
            ->assertSee('src="'.asset('storage/signs/07.png').'?v=1765500001"', false);

        // クイズ画面
        $user = User::factory()->create();
        $this->actingAs($user)->get('/quiz');
        session(['quiz.queue' => [$tea->id], 'quiz.index' => 0]);
        $this->get('/quiz/question')->assertOk()->assertSee('?v=1765500001', false);
    }

    public function test_no_screen_uses_plain_storage_url(): void
    {
        // 画像のURLは必ず Sign::imageUrl() / imageUrlFor() で作る（更新日時なしのURLを書かない）
        $views = glob(resource_path('views/**/*.blade.php')) ?: [];
        $views = array_merge($views, glob(resource_path('views/*/*/*.blade.php')) ?: []);
        $this->assertGreaterThan(20, count($views), '画面のファイルを読めている');

        foreach ($views as $file) {
            $this->assertStringNotContainsString("asset('storage/", file_get_contents($file), basename($file));
        }
    }
}
