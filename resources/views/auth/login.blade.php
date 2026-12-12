@extends('layouts.auth')

@section('title', 'ログイン')
@section('heading', 'ログイン')

@section('form')
    <x-status-message />
    <x-form-errors />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-3.5">
        @csrf
        <x-text-input name="email" type="email" label="メールアドレス" placeholder="example@mail.jp" autocomplete="email" required autofocus />
        <x-password-input name="password" label="パスワード" placeholder="8文字以上" />
        <button type="submit" class="btn-primary h-[54px] shadow-[0_4px_12px_rgba(44,100,166,0.25)]">ログイン</button>
    </form>

    <a href="{{ route('password.request') }}" class="link mx-auto inline-flex min-h-11 items-center text-sm">パスワードを忘れた方</a>
@endsection

@section('after-card')
    <div class="flex flex-col items-center gap-2.5 pb-2">
        <p class="text-sm text-ink-sub">はじめての方は</p>
        <a href="{{ route('register') }}"
           class="flex h-[50px] w-full items-center justify-center rounded-2xl border-[1.5px] border-chart-learning bg-accent-surface text-base font-bold text-accent-ink hover:bg-accent-bg">
            新規登録
        </a>
    </div>
@endsection
