@extends('layouts.auth')

@section('title', 'パスワードの再設定')
@section('heading', 'パスワードの再設定')

@section('form')
    <p class="text-sm text-ink-sub">登録したメールアドレスを入力してください。パスワード再設定用のリンクをお送りします。</p>

    <x-status-message />
    <x-form-errors />

    <form method="POST" action="{{ route('password.email') }}" class="card flex flex-col gap-5 p-5">
        @csrf
        <x-text-input name="email" type="email" label="メールアドレス" autocomplete="email" required autofocus />
        <button type="submit" class="btn-primary">再設定リンクを送信</button>
    </form>

    <p class="text-center text-sm">
        <a href="{{ route('login') }}" class="link inline-flex min-h-11 items-center">ログイン画面にもどる</a>
    </p>
@endsection
