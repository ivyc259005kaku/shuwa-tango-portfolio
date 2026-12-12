{{--
    管理画面のレイアウト（PC利用）。ヘッダーは components/admin-header（狭い幅でも文字が折り返さない）
--}}
<!DOCTYPE html>
<html lang="ja">
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-dvh bg-surface font-sans text-ink antialiased">
    <x-admin-header />

    <main class="p-4 sm:p-8">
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
