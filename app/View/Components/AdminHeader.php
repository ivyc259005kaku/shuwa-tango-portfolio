<?php

namespace App\View\Components;

use App\Support\BrandIllustration;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * 管理画面のヘッダー（ロゴ・アプリ名・「管理画面」ラベル・メニュー・ダークモード・ログアウト）
 */
class AdminHeader extends Component
{
    public ?string $logoPath;

    public function __construct()
    {
        $this->logoPath = BrandIllustration::path();
    }

    /**
     * メニューのタブ（今ある管理画面のページだけ）
     *
     * @return array<int, array{label: string, url: string, current: bool}>
     */
    public function tabs(): array
    {
        return [
            ['label' => '単語管理', 'url' => route('admin.words'), 'current' => request()->routeIs('admin.words*')],
        ];
    }

    public function render(): View
    {
        return view('components.admin-header');
    }
}
