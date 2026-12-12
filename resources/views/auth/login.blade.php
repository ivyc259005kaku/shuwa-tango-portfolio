@extends('layouts.auth')

@section('title', 'ログイン')
@section('heading', 'ログイン')

@section('form')
    <x-status-message />
    <x-form-errors />

    <form method="POST" action="{{ route('login') }}" class="card flex flex-col gap-5 p-5">
        @csrf
        <x-text-input name="email" type="email" label="メールアドレス" autocomplete="email" required autofocus />
        <x-password-input name="password" label="パスワード" />
        <button type="submit" class="btn-primary">ログイン</button>
    </form>

    <div class="flex flex-col items-center gap-1 text-sm">
        <a href="{{ route('password.request') }}" class="link inline-flex min-h-11 items-center">パスワードを忘れた方</a>
        <p class="text-ink-sub">はじめての方は <a href="{{ route('register') }}" class="link font-bold">新規登録</a></p>
    </div>
@endsection
