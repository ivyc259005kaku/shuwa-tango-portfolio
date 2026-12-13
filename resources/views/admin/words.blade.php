@extends('layouts.admin')

@section('content')
<h2 class="heading text-2xl mb-6 text-ink">単語管理</h2>

@if (session('success'))
    <div class="mb-4 rounded-xl border border-ok-line bg-ok-bg px-4 py-2 text-ok-ink">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-ng-line bg-ng-bg px-4 py-2 text-ng-ink">
        <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- 登録フォーム --}}
<div class="mb-8">
    <div id="create-form" class="hidden mt-4 p-6 rounded-[20px] border border-line bg-card">

        <form method="POST" action="{{ route('admin.words.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="flex gap-6">
                <div class="w-64 h-64 rounded-xl bg-surface flex flex-col items-center justify-center border border-line text-ink">
                    <span class="text-lg mb-4">イラスト</span>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
                </div>

                <div class="flex-1 rounded-xl border border-line bg-surface p-4 text-ink">
                    <p class="mb-2">単語の意味</p>
                    <div id="word-fields">
                        <div class="flex items-center gap-2 mb-2">
                            <span>1.</span>
                            <input type="text" name="words[]" class="rounded-lg border border-line bg-card px-2 py-1 min-w-0 flex-1 text-ink" required>
                            <button type="button" class="remove-word-btn min-w-9 rounded-lg px-2 py-1 bg-track border border-line text-sm text-ink">×</button>
                        </div>
                    </div>
                    <button type="button" id="add-word-btn" class="mt-2 rounded-lg px-3 py-1 bg-card border border-primary-line text-primary-text font-bold">
                        ＋意味を追加
                    </button>
                </div>
            </div>

            <div class="mt-4">
                <label class="block mb-1 text-ink">出典（任意）</label>
                <input type="text" name="source" class="rounded-lg border border-line bg-card px-2 py-1 w-full max-w-md text-ink">
            </div>

            {{-- クイズ選択肢（4択） --}}
            <div class="mt-6 p-4 rounded-xl bg-surface border border-line text-ink">
                <p class="mb-2 font-bold">クイズの選択肢（4択・正解を1つ選択）</p>
                @for ($i = 0; $i < 4; $i++)
                    <div class="flex items-center gap-2 mb-2">
                        <input type="radio" name="correct_option" value="{{ $i }}" required {{ $i === 0 ? 'checked' : '' }}>
                        <span>{{ $i + 1 }}.</span>
                        <input type="text" name="options[]" class="rounded-lg border border-line bg-card px-2 py-1 min-w-0 flex-1 text-ink" placeholder="選択肢{{ $i + 1 }}" required>
                    </div>
                @endfor
                <p class="text-xs text-ink-sub">※4つすべて入力してください（同じ語は使えません）。ラジオボタンで選んだ番号が正解になります。</p>
            </div>

            <button type="submit" class="mt-4 w-full max-w-md block mx-auto py-2.5 rounded-xl bg-primary font-bold text-white hover:bg-primary-press">
                単語を登録
            </button>
        </form>
    </div>
</div>

{{--
    一覧表示：画面の幅で列の数を変える（768px 未満は1列、768〜1279px は2列、1280px 以上は3列）
    カードの中は、画面ではなく「カード自体の幅」で並べ方を変える（コンテナクエリ @container）
    - カードの中の幅が 32rem（512px）以上：左にイラスト（224px）、右に単語名・出典・選択肢・ボタン
    - それより狭い：縦に並べる（右側の文字の幅が 260px を切ると窮屈になるため）
--}}
<div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($signs as $i => $sign)
        @php $wordText = $sign->words->pluck('word')->implode(' / '); @endphp
        <article class="card @container min-w-0 p-4 md:p-5" aria-labelledby="sign-title-{{ $sign->id }}">
            <p class="mb-1 text-sm text-ink-sub">問{{ $i + 1 }}</p>

            <div class="flex flex-col gap-3 @lg:flex-row @lg:gap-6">
                <img src="{{ $sign->imageUrl() }}" alt="手話のイラスト：{{ $wordText }}" loading="lazy"
                     class="h-40 w-full rounded-lg bg-illust-bg object-contain @lg:size-56 @lg:shrink-0 @lg:rounded-xl">

                <div class="flex min-w-0 flex-1 flex-col gap-3">
                    <h3 id="sign-title-{{ $sign->id }}" class="heading text-2xl leading-snug break-words text-ink">{{ $wordText }}</h3>

                    @if ($sign->source)
                        <p class="text-sm text-ink-sub">出典: {{ $sign->source }}</p>
                    @endif

                    @if ($sign->quizOptions->count() > 0)
                        <div class="text-sm">
                            <p class="mb-1.5 text-ink-sub">選択肢:</p>
                            {{-- 丸い札を横に並べる。正解は緑（色だけに頼らず、チェックと「(正解)」の文字も付ける） --}}
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($sign->quizOptions as $option)
                                    @if ($option->is_correct)
                                        <li class="inline-flex max-w-full items-center gap-1 rounded-full border border-ok-line [overflow-wrap:anywhere] bg-ok-bg px-3 py-1 font-bold text-ok-ink">
                                            <x-icon name="check" class="size-4 shrink-0" :stroke="2.5" />{{ $option->word }}(正解)
                                        </li>
                                    @else
                                        <li class="inline-flex max-w-full items-center rounded-full border border-line bg-surface [overflow-wrap:anywhere] px-3 py-1 text-ink">{{ $option->word }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-auto flex flex-wrap gap-3 pt-1">
                        <button type="button" aria-expanded="false" aria-controls="edit-form-{{ $sign->id }}"
                                onclick="const f = document.getElementById(this.getAttribute('aria-controls')); f.classList.toggle('hidden'); this.setAttribute('aria-expanded', String(!f.classList.contains('hidden')));"
                                class="inline-flex h-11 min-w-24 items-center justify-center rounded-xl border border-line bg-card px-5 text-sm font-bold text-ink hover:bg-surface">
                            編集
                        </button>

                        {{-- 削除は確認してから。送信は今までどおり POST＋@method('DELETE')＋CSRF --}}
                        <form method="POST" action="{{ route('admin.words.destroy', $sign) }}"
                              onsubmit="return confirm(@js('「'.$wordText.'」を削除しますか？この操作は取り消せません。'));">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-11 min-w-24 items-center justify-center rounded-xl border border-ng-line bg-ng-bg px-5 text-sm font-bold text-ng-ink hover:brightness-95">
                                削除
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- 編集フォーム --}}
            <div id="edit-form-{{ $sign->id }}" class="hidden mt-4 p-4 rounded-xl bg-surface border border-line text-ink">
                <form method="POST" action="{{ route('admin.words.update', $sign) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{--
                        イラスト：今の画像を小さく表示し、横に「画像を差し替える」ボタン（label。中の input は見えなくする）
                        新しい画像を選ぶと、更新する前にここでプレビューする（検証はサーバー側のまま）
                    --}}
                    <p class="mb-1.5 text-sm font-bold">イラスト</p>
                    <div class="mb-4 flex items-center gap-4" data-image-picker>
                        <img src="{{ $sign->imageUrl() }}" alt="今のイラスト：{{ $wordText }}" data-preview
                             class="size-24 shrink-0 rounded-lg border border-line bg-illust-bg object-contain">
                        <div class="flex min-w-0 flex-col items-start gap-2">
                            <div class="flex flex-wrap gap-2">
                                <label class="relative inline-flex h-11 min-w-24 cursor-pointer items-center justify-center rounded-xl border border-line bg-card px-5 text-sm font-bold text-ink hover:bg-surface has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary">
                                    画像を差し替える
                                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="sr-only" data-image-input
                                           aria-describedby="image-status-{{ $sign->id }}">
                                </label>
                                <button type="button" data-image-reset hidden
                                        class="inline-flex h-11 min-w-24 items-center justify-center rounded-xl border border-line bg-card px-5 text-sm font-bold text-ink hover:bg-surface">
                                    元に戻す
                                </button>
                            </div>
                            <p id="image-status-{{ $sign->id }}" class="text-xs break-all text-ink-sub" aria-live="polite" data-image-status
                               data-default="差し替えないときは、今の画像のままです（PNG・JPEG・WebP、5MB・縦横4000pxまで）">差し替えないときは、今の画像のままです（PNG・JPEG・WebP、5MB・縦横4000pxまで）</p>
                        </div>
                    </div>

                    <p class="mb-1 text-sm">単語の意味</p>
                    <div id="word-fields-{{ $sign->id }}">
                        @foreach ($sign->words as $wi => $word)
                            <div class="flex items-center gap-2 mb-2">
                                <span>{{ $wi + 1 }}.</span>
                                <input type="text" name="words[]" value="{{ $word->word }}" class="rounded-lg border border-line bg-card px-2 py-1 min-w-0 flex-1 text-ink" required>
                                <button type="button" class="remove-word-btn min-w-9 rounded-lg px-2 py-1 bg-track border border-line text-sm text-ink">×</button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="add-word-btn mt-1 mb-2 rounded-lg px-3 py-1 bg-card border border-primary-line text-sm text-primary-text font-bold"
                            data-target="word-fields-{{ $sign->id }}">
                        ＋意味を追加
                    </button>

                    <label class="block text-sm mb-1 mt-2">出典（任意）</label>
                    <input type="text" name="source" value="{{ $sign->source }}" class="rounded-lg border border-line bg-card px-2 py-1 w-full mb-3 text-ink">

                    {{-- クイズ選択肢（4択）編集 --}}
                    <div class="mt-4 p-3 rounded-xl bg-surface border border-line text-ink">
                        <p class="mb-2 font-bold text-sm">クイズの選択肢（4択・正解を1つ選択）</p>
                        @for ($i = 0; $i < 4; $i++)
                            @php
                                $existingOption = $sign->quizOptions[$i] ?? null;
                            @endphp
                            <div class="flex items-center gap-2 mb-2">
                                <input type="radio" name="correct_option" value="{{ $i }}" required
                                       {{ $existingOption && $existingOption->is_correct ? 'checked' : (!$existingOption && $i === 0 ? 'checked' : '') }}>
                                <span>{{ $i + 1 }}.</span>
                                <input type="text" name="options[]" value="{{ $existingOption->word ?? '' }}"
                                       class="rounded-lg border border-line bg-card px-2 py-1 min-w-0 flex-1 text-ink" placeholder="選択肢{{ $i + 1 }}" required>
                            </div>
                        @endfor
                        <p class="text-xs text-ink-sub">※4つすべて入力してください（同じ語は使えません）。ラジオボタンで選んだ番号が正解になります。</p>
                    </div>

                    <button type="submit" class="mt-3 w-full py-2.5 rounded-xl bg-primary font-bold text-white hover:bg-primary-press">
                        更新する
                    </button>
                </form>
            </div>
        </article>
    @endforeach
</div>

<a href="{{ route('home') }}" class="mt-8 block max-w-md mx-auto py-2.5 rounded-xl bg-primary font-bold text-white hover:bg-primary-press text-center">
    ホームにもどる
</a>

<script>
function renumber(container) {
    Array.from(container.children).forEach((div, index) => {
        div.querySelector('span').textContent = (index + 1) + '.';
    });
}

function attachRemoveEvent(div, container) {
    const btn = div.querySelector('.remove-word-btn');
    btn.addEventListener('click', function () {
        if (container.children.length <= 1) {
            alert('単語の意味は最低1つ必要です。');
            return;
        }
        div.remove();
        renumber(container);
    });
}

function addWordField(container) {
    const count = container.children.length + 1;
    const div = document.createElement('div');
    div.className = 'flex items-center gap-2 mb-2';
    div.innerHTML = `
        <span>${count}.</span>
        <input type="text" name="words[]" class="rounded-lg border border-line bg-card px-2 py-1 min-w-0 flex-1 text-ink" required>
        <button type="button" class="remove-word-btn min-w-9 rounded-lg px-2 py-1 bg-track border border-line text-sm text-ink">×</button>
    `;
    container.appendChild(div);
    attachRemoveEvent(div, container);
}

// 新規登録フォームの「＋意味を追加」
const createContainer = document.getElementById('word-fields');
document.getElementById('add-word-btn').addEventListener('click', function () {
    addWordField(createContainer);
});
Array.from(createContainer.children).forEach(function (div) {
    attachRemoveEvent(div, createContainer);
});

// 編集フォームの「画像を差し替える」：選んだ画像を、更新する前にプレビューする
// （ここでは表示だけ。形式・サイズの検証はサーバー側で行う）
document.querySelectorAll('[data-image-picker]').forEach(function (picker) {
    const input = picker.querySelector('[data-image-input]');
    const preview = picker.querySelector('[data-preview]');
    const status = picker.querySelector('[data-image-status]');
    const reset = picker.querySelector('[data-image-reset]');
    const original = { src: preview.src, alt: preview.alt };
    let objectUrl = null;

    function clearObjectUrl() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    }

    function showOriginal() {
        clearObjectUrl();
        preview.src = original.src;
        preview.alt = original.alt;
        status.textContent = status.dataset.default;
        reset.hidden = true;
    }

    input.addEventListener('change', function () {
        const file = input.files[0];
        if (!file) {
            showOriginal();
            return;
        }
        reset.hidden = false;
        if (!file.type.startsWith('image/')) {
            clearObjectUrl();
            preview.src = original.src;
            preview.alt = original.alt;
            status.textContent = '選んだファイル：' + file.name + '（画像ではないため、プレビューできません）';
            return;
        }
        clearObjectUrl();
        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        preview.alt = '新しく選んだ画像のプレビュー';
        status.textContent = '新しい画像：' + file.name + '（「更新する」を押すと差し替わります）';
    });

    reset.addEventListener('click', function () {
        input.value = '';
        showOriginal();
    });
});

// 各編集フォームの「＋意味を追加」＆最初から表示されている欄
document.querySelectorAll('.add-word-btn').forEach(function (btn) {
    const container = document.getElementById(btn.dataset.target);
    btn.addEventListener('click', function () {
        addWordField(container);
    });
    Array.from(container.children).forEach(function (div) {
        attachRemoveEvent(div, container);
    });
});
</script>
@endsection
