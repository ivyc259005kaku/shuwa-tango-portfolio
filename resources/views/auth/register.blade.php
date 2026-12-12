@extends('layouts.auth')

@section('title', '新規登録')
@section('heading', '新規登録')

@section('form')
    <x-form-errors />

    <form method="POST" action="{{ route('register') }}" class="card flex flex-col gap-5 p-5">
        @csrf
        <x-text-input name="name" label="名前" autocomplete="name" required autofocus />
        <x-text-input name="email" type="email" label="メールアドレス" autocomplete="email" required />
        <x-password-input name="password" label="パスワード" autocomplete="new-password" hint="8文字以上" />
        <x-password-input name="password_confirmation" label="パスワード（確認）" autocomplete="new-password" />
        <button type="submit" class="btn-primary">登録</button>
    </form>

    <p class="text-center text-sm text-ink-sub">
        登録済みの方は <a href="{{ route('login') }}" class="link font-bold">ログイン</a>
    </p>
@endsection
