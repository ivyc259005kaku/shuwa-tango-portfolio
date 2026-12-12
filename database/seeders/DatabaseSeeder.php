<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * 初期データを登録する（php artisan migrate --seed / db:seed）
     * テスト用の固定パスワードのユーザーは作らない。
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SignSeeder::class,
        ]);
    }
}
