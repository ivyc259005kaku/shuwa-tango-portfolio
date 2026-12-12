<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 回答の記録に「選んだ選択肢」を残す（結果画面の「あなたの答え：◯◯」に使う）
 *
 * - 空でもよい（この列を追加する前の記録は空のまま）
 * - 管理者が選択肢を削除・編集しても回答の記録が消えたりエラーになったりしないよう、
 *   選択肢が消えたら空にする（nullOnDelete）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_results', function (Blueprint $table) {
            $table->foreignId('quiz_option_id')
                ->nullable()
                ->after('sign_id')
                ->constrained('quiz_options')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quiz_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quiz_option_id');
        });
    }
};
