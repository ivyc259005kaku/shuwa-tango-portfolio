<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizResult extends Model
{
    // created_at / updated_at カラムを持たないため無効化（answered_atのみ使用）
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'sign_id',
        'quiz_option_id', // 選んだ選択肢（選択肢が削除されたら null）
        'is_correct',
        'answered_at',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'answered_at' => 'datetime',
    ];

    /**
     * 回答したユーザー
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 出題されたイラスト
     */
    public function sign()
    {
        return $this->belongsTo(Sign::class);
    }

    /**
     * 選んだ選択肢（管理者が選択肢を削除・編集すると null になる）
     */
    public function quizOption()
    {
        return $this->belongsTo(QuizOption::class);
    }
}
