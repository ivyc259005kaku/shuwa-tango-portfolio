<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Sign extends Model
{
    use HasFactory;

    protected $fillable = [
        'image_path',
        'source',
    ];

    /**
     * このイラストに紐づく単語（意味）一覧
     */
    public function words()
    {
        return $this->hasMany(SignWord::class);
    }

     /**
     * このイラストに紐づく選択肢一覧
     */
    public function quizOptions()
    {
        return $this->hasMany(QuizOption::class);
    }

     /**
    * このイラストに対する回答結果一覧
     */
    public function quizResults()
    {
        return $this->hasMany(QuizResult::class);
    }

   /**
     * このイラストに対する学習進捗一覧
     */
    public function userProgress()
    {
        return $this->hasMany(UserProgress::class);
    }

    /**
     * 横長の画像か（2コマの画像は 1600×800）。クイズ画面で画像の枠を横長にするために使う
     * 画像が読めないときは false（正方形の枠で表示する）
     */
    public function isWideImage(): bool
    {
        $path = Storage::disk('public')->path($this->image_path);
        $size = is_file($path) ? @getimagesize($path) : false;

        return $size !== false && $size[1] > 0 && $size[0] / $size[1] >= 1.5;
    }

    /**
     * 画像のURL（ブラウザが古い画像を使い続けないよう、ファイルの更新日時を ?v= に付ける）
     */
    public function imageUrl(): string
    {
        return self::imageUrlFor($this->image_path);
    }

    /**
     * public ディスクの画像パス（signs/01.png など）から、表示用のURLを作る
     * 画像を作り直すと更新日時が変わり、URLも変わるので、ブラウザは新しい画像を読み込む。
     * ファイルが見つからないときは ?v= を付けない
     */
    public static function imageUrlFor(string $path): string
    {
        $url = asset('storage/'.$path);
        $file = Storage::disk('public')->path($path);

        return is_file($file) ? $url.'?v='.filemtime($file) : $url;
    }
}
