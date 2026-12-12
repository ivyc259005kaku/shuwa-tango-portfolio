<?php

namespace App\Support;

use App\Models\Sign;

/**
 * アプリの顔として使う「ありがとう」のイラスト（ログイン画面の上部・管理画面のロゴ）
 *
 * DB に登録済みの単語「ありがとう」の画像のパスを返す（ファイルはコピーしない）。
 * 見つからないとき（単語を削除した場合など）は null。
 */
class BrandIllustration
{
    public const WORD = 'ありがとう';

    public static function path(): ?string
    {
        return Sign::whereHas('words', fn ($query) => $query->where('word', self::WORD))
            ->orderBy('id')
            ->value('image_path');
    }

    /** 表示用のURL（更新日時つき）。見つからないときは null */
    public static function url(): ?string
    {
        $path = self::path();

        return $path === null ? null : Sign::imageUrlFor($path);
    }
}
