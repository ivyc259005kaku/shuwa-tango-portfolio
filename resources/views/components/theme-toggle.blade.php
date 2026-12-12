{{--
    ダークモードの切り替えボタン（既存の仕組み：<html> の dark クラス＋localStorage の theme）
    押したときの処理は resources/js/app.js（data-theme-toggle）。状態は aria-pressed で読み上げる
--}}
@props(['compact' => false])
<button type="button" data-theme-toggle aria-pressed="false"
        {{ $attributes->merge(['class' => $compact
            ? 'inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-field-line bg-card text-ink hover:bg-surface'
            : 'flex h-13 w-full items-center gap-3 rounded-2xl border border-line bg-card px-4 text-left text-base text-ink']) }}
        @if ($compact) aria-label="ダークモード" @endif>
    <x-icon name="moon" class="size-5 dark:hidden" />
    <x-icon name="sun" class="hidden size-5 dark:block" />
    @unless ($compact)
        <span class="flex-1">ダークモード</span>
        <span class="text-sm text-ink-sub"><span class="dark:hidden">オフ</span><span class="hidden dark:inline">オン</span></span>
    @endunless
</button>
