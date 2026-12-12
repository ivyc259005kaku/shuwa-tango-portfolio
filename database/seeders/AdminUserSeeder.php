<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * 初期管理者を作成する。メールアドレスとパスワードは .env（ADMIN_EMAIL / ADMIN_PASSWORD）から読む。
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('.env の ADMIN_EMAIL と ADMIN_PASSWORD を設定してから実行してください。');
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('.env の ADMIN_EMAIL がメールアドレスの形式になっていません。');
        }
        if (mb_strlen($password) < 8) {
            throw new RuntimeException('.env の ADMIN_PASSWORD は8文字以上にしてください。');
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = '管理者';
        $admin->password = $password;   // hashed キャストで自動的にハッシュ化される
        $admin->role = 'admin';         // role は $fillable に含めていないので直接代入する
        $admin->email_verified_at ??= now();
        $admin->save();

        $this->command?->info("管理者ユーザーを作成しました（{$email}）");
    }
}
