<?php

return [
    'required' => ':attributeを入力してください。',
    'confirmed' => ':attributeの確認が一致しません。',
    'min' => [
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'max' => [
        'string' => ':attributeは:max文字以内で入力してください。',
        'file' => ':attributeは:maxKB以下のファイルを選んでください。',
    ],
    'email' => ':attributeは有効なメールアドレスの形式で入力してください。',
    'unique' => 'この:attributeは既に使用されています。',
    'string' => ':attributeは文字列で入力してください。',
    'image' => ':attributeには画像ファイルを選んでください。',
    'mimes' => ':attributeは :values 形式のファイルを選んでください。',
    'dimensions' => ':attributeの大きさ（幅・高さ）が大きすぎます。4000ピクセル以下の画像を選んでください。',
    'size' => [
        'array' => ':attributeは:size個すべて入力してください。',
    ],
    'distinct' => ':attributeに同じ語が入っています。',
    'array' => ':attributeの形式が正しくありません。',
    'integer' => ':attributeの形式が正しくありません。',
    'in' => ':attributeの選び方が正しくありません。',
    'uploaded' =>':attributeのアップロードに失敗しました。ファイルが大きすぎる可能性があります。',

    'attributes' => [
        'image' => '画像',
        'words' => '単語の意味',
        'words.*' => '単語の意味',
        'options' => 'クイズの選択肢',
        'options.*' => 'クイズの選択肢',
        'correct_option' => '正解の選択肢',
        'current_password' => '現在のパスワード',
        'password' => '新しいパスワード',
        'password_confirmation' => '新しいパスワード（確認）',
        'name' => 'お名前',
        'email' => 'メールアドレス',
    ],
];
