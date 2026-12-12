@extends('layouts.app')

@section('title', '設定')
@section('nav', 'settings')

@section('content')
<div class="flex flex-col gap-6">
    <header class="flex flex-col gap-1.5">
        <p class="text-[13px] tracking-[0.04em] text-ink-sub">手話単語学習</p>
        <h1 class="heading text-[23px]">設定</h1>
    </header>

    <x-status-message />

    {{-- 表示とログアウト（授業版ではヘッダーにあったもの） --}}
    <section class="flex flex-col gap-3" aria-label="表示とログアウト">
        <x-theme-toggle />

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex h-13 w-full items-center gap-3 rounded-2xl border border-line bg-card px-4 text-left text-base text-ink hover:bg-surface">
                <x-icon name="logout" class="size-5" />
                ログアウト
            </button>
        </form>
    </section>

    {{-- パスワード変更 --}}
    <section class="card flex flex-col gap-4 p-5" aria-labelledby="password-heading">
        <h2 id="password-heading" class="heading text-[17px]">パスワード変更</h2>

        <x-form-errors bag="updatePassword" />

        <form method="POST" action="{{ route('account.password.update') }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            <x-password-input name="current_password" label="現在のパスワード" />
            <x-password-input name="password" id="new_password" label="新しいパスワード" autocomplete="new-password" hint="8文字以上" />
            <x-password-input name="password_confirmation" id="new_password_confirmation" label="新しいパスワード（確認）" autocomplete="new-password" />
            <button type="submit" class="btn-primary">パスワードを変更する</button>
        </form>
    </section>

    {{-- 退会 --}}
    <section class="flex flex-col gap-3 rounded-[20px] border border-ng-line bg-card p-5" aria-labelledby="delete-heading">
        <h2 id="delete-heading" class="heading text-[17px] text-ng-ink">退会</h2>
        <p class="text-sm text-ink-sub">退会すると、学習履歴を含むすべてのデータが削除され、元に戻すことはできません。</p>

        <x-form-errors bag="deleteAccount" />

        <button type="button" aria-expanded="{{ $errors->deleteAccount->any() ? 'true' : 'false' }}" aria-controls="delete-confirm"
                onclick="const p = document.getElementById('delete-confirm'); const open = p.classList.toggle('hidden') === false; this.setAttribute('aria-expanded', open);"
                class="flex h-13 w-full items-center justify-center rounded-2xl border-[1.5px] border-ng-line bg-ng-bg px-4 text-base font-bold text-ng-ink">
            退会手続きへ進む
        </button>

        <div id="delete-confirm" class="{{ $errors->deleteAccount->any() ? '' : 'hidden' }} border-t border-line pt-4">
            <form method="POST" action="{{ route('account.destroy') }}" class="flex flex-col gap-4"
                  onsubmit="return confirm('本当に退会しますか？この操作は取り消せません。');">
                @csrf
                @method('DELETE')
                <x-password-input name="password" id="delete_password" label="確認のためパスワードを入力してください" />
                {{-- 退会ボタンの赤は、白い文字とのコントラストが 4.5:1 以上の色（ng-ink は明るいテーマ用の濃い赤） --}}
                <button type="submit" class="flex h-13 w-full items-center justify-center rounded-2xl bg-[#B23A2E] px-4 text-base font-bold text-white hover:bg-[#962F25]">
                    退会する
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
