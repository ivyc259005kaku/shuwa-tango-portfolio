@extends('layouts.auth')

@section('title', '新規登録')
@section('heading', '新規登録')

@section('form')
    <x-form-errors />

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3.5">
        @csrf
        <x-text-input name="name" label="名前" autocomplete="name" required autofocus />
        <x-text-input name="email" type="email" label="メールアドレス" placeholder="example@mail.jp" autocomplete="email" required />
        <x-password-input name="password" label="パスワード" autocomplete="new-password" hint="8文字以上" />
        <x-password-input name="password_confirmation" label="パスワード（確認）" autocomplete="new-password" />
        <button type="submit" class="btn-primary h-[54px] shadow-[0_4px_12px_rgba(44,100,166,0.25)]">登録</button>
    </form>
@endsection

@section('after-card')
    <p class="pb-2 text-center text-sm text-ink-sub">
        登録済みの方は <a href="{{ route('login') }}" class="link inline-flex min-h-11 items-center font-bold">ログイン</a>
    </p>
@endsection
