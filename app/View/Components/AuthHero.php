<?php

namespace App\View\Components;

use App\Support\BrandIllustration;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * ログイン前の画面（ログイン・新規登録・パスワード再設定）の上部
 * アプリ名と、丸く切り抜いた「ありがとう」のイラスト（見つからないときはイラストを出さない）
 */
class AuthHero extends Component
{
    public ?string $imagePath;

    public function __construct()
    {
        $this->imagePath = BrandIllustration::path();
    }

    public function render(): View
    {
        return view('components.auth-hero');
    }
}
