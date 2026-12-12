{{--
    管理画面のヘッダー（mock_AdminHeader.html）
    - 文字は折り返さない。幅が狭いとき（640px 未満）はラベルを「管理」に短くし、ログアウトはアイコンだけにする
    - ダークモードでも同じ形で、色だけ変わる（CSS 変数）
--}}
<header class="sticky top-0 z-50 overflow-hidden border-b border-line bg-linear-100 from-hero-from via-hero-mid via-55% to-hero-to">
    <div class="h-1 bg-linear-90 from-primary to-[#F472B6]" aria-hidden="true"></div>

    {{-- 飾り（広い画面のときだけ） --}}
    <svg class="absolute left-1/2 top-1 hidden h-[76px] w-[1280px] -translate-x-1/2 md:block" viewBox="0 0 1280 76" aria-hidden="true" focusable="false">
        <circle cx="560" cy="20" r="6" fill="var(--app-chart-learning)" opacity="0.6"/>
        <circle cx="720" cy="58" r="8" fill="var(--app-primary-line)"/>
        <path d="M640 30l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="#F472B6" opacity="0.5"/>
    </svg>

    <div class="relative flex h-16 items-center gap-2 px-3.5 sm:h-[72px] sm:gap-3.5 sm:px-8">
        <a href="{{ route('admin.words') }}" class="flex min-w-0 items-center gap-2 sm:gap-3.5">
            @if ($logoPath)
                <span class="size-9 shrink-0 overflow-hidden rounded-full border-2 border-white bg-white shadow-[0_2px_8px_rgba(44,100,166,0.18)] sm:size-11">
                    <img src="{{ asset('storage/' . $logoPath) }}" alt="" class="size-full object-cover object-[center_25%]">
                </span>
            @endif
            <span class="whitespace-nowrap font-heading text-lg font-bold text-brand sm:text-[22px]">手話単語学習</span>
        </a>
        <span class="inline-flex h-6 shrink-0 items-center whitespace-nowrap rounded-full bg-accent-bg px-2 text-[11px] font-bold text-accent-ink sm:h-[26px] sm:px-3 sm:text-xs">
            <span class="sm:hidden">管理</span><span class="hidden sm:inline">管理画面</span>
        </span>

        <nav aria-label="管理メニュー" class="ml-8 hidden gap-1 md:flex">
            @foreach ($tabs() as $tab)
                <a href="{{ $tab['url'] }}" @if ($tab['current']) aria-current="page" @endif
                   @class([
                       'flex h-10 items-center whitespace-nowrap rounded-full px-4 text-sm',
                       'bg-card font-bold text-primary-text shadow-[0_1px_4px_rgba(31,43,58,0.08)]' => $tab['current'],
                       'text-ink-sub hover:bg-card' => ! $tab['current'],
                   ])>{{ $tab['label'] }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2.5">
            <span class="hidden whitespace-nowrap text-[13px] text-ink-sub lg:inline">管理者でログイン中</span>

            <x-theme-toggle compact />

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="ログアウト"
                        class="flex h-11 min-w-11 items-center justify-center gap-2 whitespace-nowrap rounded-full border border-field-line bg-card text-sm text-ink hover:bg-surface sm:px-[18px]">
                    <x-icon name="logout" class="size-[18px]" />
                    <span class="hidden sm:inline">ログアウト</span>
                </button>
            </form>
        </div>
    </div>
</header>
