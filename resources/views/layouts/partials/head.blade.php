<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>@hasSection('title')@yield('title') | @endif手話単語学習</title>
<script>
    // 画面が一瞬白く表示されないよう、本文を表示する前にダークモードのクラスを付ける
    if (localStorage.getItem('theme') === 'dark') {
        document.documentElement.classList.add('dark');
    }
</script>
{{-- フォント：見出し Zen Maru Gothic、本文 Noto Sans JP（display=swap で、読み込み中も文字を表示する） --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&family=Zen+Maru+Gothic:wght@500;700&display=swap">
{{-- CSS/JS は Vite でビルドしたものを読み込む（npm run build） --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])
