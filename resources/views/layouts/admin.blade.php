{{--
    管理画面のレイアウト（PC利用）。授業版のヘッダー型の配置はそのままで、色とフォントだけ新しいテーマに合わせている
--}}
<!DOCTYPE html>
<html lang="ja">
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-dvh bg-surface font-sans text-ink antialiased">
    <header class="sticky top-0 z-50 flex items-center justify-between gap-4 border-b border-line bg-card px-8 py-4">
        <a href="{{ route('admin.words') }}" class="heading text-xl text-ink md:text-2xl">手話単語学習 <span class="text-base text-ink-sub">管理画面</span></a>

        <div class="flex items-center gap-3">
            <x-theme-toggle compact />

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-full border border-line bg-card px-4 text-sm text-ink hover:bg-surface">
                    <x-icon name="logout" class="size-5" />
                    ログアウト
                </button>
            </form>
        </div>
    </header>

    <main class="p-8">
        @yield('content')
    </main>

    {{-- 単語登録フォームを開く丸いボタン --}}
    <a href="{{ route('admin.words') }}" onclick="return handleWordButton(event)"
       class="fixed bottom-8 right-8 z-50 flex size-24 items-center justify-center rounded-full bg-primary text-center text-sm font-bold text-white shadow-lg hover:bg-primary-press">
        単語登録
    </a>

    <script>
        function handleWordButton(event) {
            const form = document.getElementById('create-form');
            if (form) {
                event.preventDefault();
                form.classList.toggle('hidden');
                form.scrollIntoView({ behavior: 'smooth' });
            }
            return true;
        }
    </script>
</body>
</html>
