{{--
    ログイン前の画面（ログイン・新規登録・パスワード再設定）の共通の枠
    上部はアプリ名と「ありがとう」のイラスト、その下に白いカード（見出しはカードの中）
--}}
@extends('layouts.app')

@section('content')
<x-auth-hero />

<div class="relative flex flex-col gap-[18px]">
    @yield('before-card')

    <section class="flex flex-col gap-3.5 rounded-[22px] border border-line bg-card px-[18px] py-[22px] shadow-[0_4px_16px_rgba(31,43,58,0.06)]"
             aria-labelledby="auth-heading">
        <h1 id="auth-heading" class="heading text-center text-lg">@yield('heading')</h1>
        @yield('form')
    </section>

    @yield('after-card')
</div>
@endsection
