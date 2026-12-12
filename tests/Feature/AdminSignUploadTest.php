<?php

namespace Tests\Feature;

use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * ④ 画像アップロードの検証 ／ 管理画面の権限
 */
class AdminSignUploadTest extends TestCase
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

    private function payload(UploadedFile $image): array
    {
        return [
            'image' => $image,
            'words' => ['ありがとう'],
            'options' => ['ありがとう', 'すみません', 'こんにちは', 'さようなら'],
            'correct_option' => 0,
        ];
    }

    public function test_admin_can_upload_png(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/words', $this->payload(UploadedFile::fake()->image('sign.png', 800, 800)))
            ->assertRedirect(route('admin.words'))
            ->assertSessionHasNoErrors();

        $sign = Sign::firstOrFail();
        Storage::disk('public')->assertExists($sign->image_path);
        $this->assertCount(4, $sign->quizOptions);
    }

    public function test_svg_is_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->actingAs($this->admin)->post('/admin/words', $this->payload($svg))->assertSessionHasErrors('image');
        $this->assertSame(0, Sign::count());
    }

    public function test_non_image_with_png_extension_is_rejected(): void
    {
        $fake = UploadedFile::fake()->createWithContent('fake.png', '<?php echo "hello"; ?>');

        $this->actingAs($this->admin)->post('/admin/words', $this->payload($fake))->assertSessionHasErrors('image');
        $this->assertSame(0, Sign::count());
    }

    public function test_file_over_5mb_is_rejected(): void
    {
        $big = UploadedFile::fake()->image('big.png', 800, 800)->size(5121);

        $this->actingAs($this->admin)->post('/admin/words', $this->payload($big))->assertSessionHasErrors('image');
    }

    public function test_too_large_dimensions_are_rejected(): void
    {
        $wide = UploadedFile::fake()->image('wide.png', 4001, 10);

        $this->actingAs($this->admin)->post('/admin/words', $this->payload($wide))->assertSessionHasErrors('image');
    }

    public function test_normal_user_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create();
        $sign = Sign::create(['image_path' => 'signs/x.png']);

        $this->actingAs($user)->get('/admin/words')->assertForbidden();
        $this->actingAs($user)->post('/admin/words', $this->payload(UploadedFile::fake()->image('a.png')))->assertForbidden();
        $this->actingAs($user)->put("/admin/words/{$sign->id}", ['words' => ['x']])->assertForbidden();
        $this->actingAs($user)->delete("/admin/words/{$sign->id}")->assertForbidden();
        $this->assertSame(1, Sign::count());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/words')->assertRedirect(route('login'));
    }
}
