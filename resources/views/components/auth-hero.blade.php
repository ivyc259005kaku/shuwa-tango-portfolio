{{-- ログイン前の画面の上部（グラデーションの背景・飾り・アプリ名・「ありがとう」のイラスト） --}}
<div class="relative -mx-5 -mt-7 mb-[30px] flex flex-col items-center gap-2.5 px-5 pt-9">
    {{-- 背景（下の角を丸めたグラデーション） --}}
    <div class="absolute inset-x-0 top-0 h-[330px] rounded-b-[36px] bg-linear-160 from-hero-from via-hero-mid to-hero-to" aria-hidden="true"></div>
    {{-- 飾りの丸と星 --}}
    <svg class="absolute left-1/2 top-0 h-[330px] w-[390px] -translate-x-1/2" viewBox="0 0 390 330" aria-hidden="true" focusable="false">
        <circle cx="44" cy="70" r="7" fill="var(--app-chart-learning)" opacity="0.7"/>
        <circle cx="352" cy="54" r="10" fill="var(--app-primary-line)"/>
        <circle cx="330" cy="250" r="6" fill="var(--app-chart-learning)" opacity="0.7"/>
        <circle cx="62" cy="262" r="9" fill="var(--app-primary-line)"/>
        <path d="M300 112l4 9 9 4-9 4-4 9-4-9-9-4 9-4z" fill="#F472B6" opacity="0.55"/>
        <path d="M84 150l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="var(--app-primary)" opacity="0.35"/>
    </svg>

    <p class="relative font-heading text-[26px] font-bold leading-none text-brand">手話単語学習</p>

    @if ($imagePath)
        <div class="relative size-[150px] overflow-hidden rounded-full border-4 border-white bg-white shadow-[0_6px_20px_rgba(44,100,166,0.15)]">
            <img src="{{ asset('storage/' . $imagePath) }}" alt="手話で「ありがとう」を表す女性のイラスト"
                 class="size-full object-cover object-[center_25%]">
        </div>
    @endif
</div>
