@extends('layouts.auth')

@section('title', '新しいパスワードの設定')
@section('heading', '新しいパスワードの設定')

@section('form')
    <x-form-errors />

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-3.5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ old('email', $email) }}">
        <x-password-input name="password" label="新しいパスワード" autocomplete="new-password" hint="8文字以上" />
        <x-password-input name="password_confirmation" label="新しいパスワード（確認）" autocomplete="new-password" />
        <button type="submit" class="btn-primary h-[54px] shadow-[0_4px_12px_rgba(44,100,166,0.25)]">パスワードを変更する</button>
    </form>
@endsection
