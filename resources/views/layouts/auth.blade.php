{{-- ログイン前の画面（ログイン・新規登録・パスワード再設定）の共通の枠 --}}
@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-6 pt-6">
    <header class="flex flex-col items-center gap-1 text-center">
        <p class="text-[13px] tracking-[0.04em] text-ink-sub">手話単語学習</p>
        <h1 class="heading text-[24px]">@yield('heading')</h1>
    </header>

    @yield('form')
</div>
@endsection
