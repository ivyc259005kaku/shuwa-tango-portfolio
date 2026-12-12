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
                            <input type="text" name="words[]" class="rounded-lg border border-line bg-card px-2 py-1 flex-1 text-ink" required>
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
                        <input type="text" name="options[]" class="rounded-lg border border-line bg-card px-2 py-1 flex-1 text-ink" placeholder="選択肢{{ $i + 1 }}" required>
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

{{-- 一覧表示 --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @foreach ($signs as $i => $sign)
        <div class="card p-4">
            <p class="text-sm text-ink-sub mb-1">問{{ $i + 1 }}</p>
            <img src="{{ asset('storage/' . $sign->image_path) }}" alt="イラスト" class="w-full h-40 object-contain mb-3 rounded-lg bg-illust-bg">

            <ul class="mb-3 text-ink">
                @foreach ($sign->words as $wi => $word)
                    <li>{{ $wi + 1 }}. [{{ $word->word }}]</li>
                @endforeach
            </ul>

            @if ($sign->source)
                <p class="text-sm text-ink-sub mb-3">出典: {{ $sign->source }}</p>
            @endif

            @if ($sign->quizOptions->count() > 0)
                <div class="mb-3 text-sm">
                    <p class="text-ink-sub mb-1">選択肢:</p>
                    <ul class="text-ink">
                        @foreach ($sign->quizOptions as $option)
                            <li class="{{ $option->is_correct ? 'text-ok-ink font-bold' : '' }}">
                                {{ $option->word }} {{ $option->is_correct ? '(正解)' : '' }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex gap-2">
                <button type="button" onclick="document.getElementById('edit-form-{{ $sign->id }}').classList.toggle('hidden')"
                        class="rounded-lg px-3 py-1 bg-card border border-line text-sm text-ink hover:bg-surface">
                    編集
                </button>

                <form method="POST" action="{{ route('admin.words.destroy', $sign) }}"
                      onsubmit="return confirm('本当に削除しますか？');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg px-3 py-1 bg-ng-bg border border-ng-line text-sm text-ng-ink">
                        削除
                    </button>
                </form>
            </div>

            {{-- 編集フォーム --}}
            <div id="edit-form-{{ $sign->id }}" class="hidden mt-4 p-4 rounded-xl bg-surface border border-line text-ink">
                <form method="POST" action="{{ route('admin.words.update', $sign) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <label class="block text-sm mb-1">画像を差し替える（任意）</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="mb-3">

                    <p class="mb-1 text-sm">単語の意味</p>
                    <div id="word-fields-{{ $sign->id }}">
                        @foreach ($sign->words as $wi => $word)
                            <div class="flex items-center gap-2 mb-2">
                                <span>{{ $wi + 1 }}.</span>
                                <input type="text" name="words[]" value="{{ $word->word }}" class="rounded-lg border border-line bg-card px-2 py-1 flex-1 text-ink" required>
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
                                       class="rounded-lg border border-line bg-card px-2 py-1 flex-1 text-ink" placeholder="選択肢{{ $i + 1 }}" required>
                            </div>
                        @endfor
                        <p class="text-xs text-ink-sub">※4つすべて入力してください（同じ語は使えません）。ラジオボタンで選んだ番号が正解になります。</p>
                    </div>

                    <button type="submit" class="mt-3 w-full py-2.5 rounded-xl bg-primary font-bold text-white hover:bg-primary-press">
                        更新する
                    </button>
                </form>
            </div>
        </div>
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
        <input type="text" name="words[]" class="rounded-lg border border-line bg-card px-2 py-1 flex-1 text-ink" required>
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
