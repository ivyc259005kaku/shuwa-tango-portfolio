{{--
    一般ユーザー向けのレイアウト（スマホ優先。PCでは中央に幅 max 430px で表示）
    - @section('nav', 'home') のように書いた画面だけ、下に固定メニューを表示する（クイズ・結果・ログイン画面などは出さない）
--}}
<!DOCTYPE html>
<html lang="ja">
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-dvh bg-surface font-sans text-ink antialiased">
    <div class="mx-auto flex min-h-dvh w-full max-w-[430px] flex-col">
        <main class="flex flex-1 flex-col px-5 pt-7 @hasSection('nav') pb-[calc(72px+24px)] @else pb-6 @endif">
            @yield('content')
        </main>
    </div>

    @hasSection('nav')
        <x-bottom-nav :current="trim($__env->yieldContent('nav'))" />
    @endif
</body>
</html>
