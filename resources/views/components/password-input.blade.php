{{--
    パスワード入力欄（目のボタンで表示・非表示を切り替える。処理は resources/js/app.js の data-password-toggle）
--}}
@props(['name', 'id' => null, 'label', 'autocomplete' => 'current-password', 'hint' => null])
@php $id ??= $name; @endphp
<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-sm font-bold">{{ $label }}</label>
    <div class="relative">
        <input type="password" name="{{ $name }}" id="{{ $id }}" autocomplete="{{ $autocomplete }}" required
               @if ($hint) aria-describedby="{{ $id }}-hint" @endif
               {{ $attributes->merge(['class' => 'field pr-12']) }}>
        <button type="button" data-password-toggle="{{ $id }}" aria-label="パスワードを表示する" aria-pressed="false"
                class="absolute right-1 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-lg text-ink-sub hover:text-ink">
            <x-icon name="eye" class="size-5" data-eye-open />
            <x-icon name="eye-off" class="hidden size-5" data-eye-closed />
        </button>
    </div>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-ink-sub">{{ $hint }}</p>
    @endif
</div>
