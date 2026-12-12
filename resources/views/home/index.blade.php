@extends('layouts.app')

@section('title', 'ホーム')
@section('nav', 'home')

@section('content')
<div class="flex flex-col gap-5">

    {{-- 上部：アプリ名・連続学習日数・見出し --}}
    <header class="flex flex-col gap-1.5">
        <div class="flex min-h-[26px] items-center justify-between">
            <p class="text-[13px] tracking-[0.04em] text-ink-sub">手話単語学習</p>
            @if ($streakDays >= 2)
                <span class="pill">{{ $streakDays }}日連続で学習中</span>
            @endif
        </div>
        <h1 class="heading leading-[1.4]">
            <span class="block text-base font-medium tracking-[0.08em] text-ink-sub">今日も少しずつ、</span>
            <span class="text-[27px] tracking-[0.02em]"><span class="highlight px-0.5 text-primary-text">手話</span>を覚えましょう</span>
        </h1>
    </header>

    {{-- お知らせ（中断しました／出題できる問題がない など） --}}
    @if (session('status'))
        <p class="card px-4 py-3 text-sm" role="status">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="flex items-center gap-2 rounded-2xl border border-ng-line bg-ng-bg px-4 py-3 text-sm text-ng-ink" role="alert">
            <x-icon name="alert" class="size-5" />{{ session('error') }}
        </p>
    @endif

    {{-- 進み具合カード --}}
    @php
        $chartLabel = "全{$progress['total']}語のうち、習得済み{$progress['mastered']}語、学習中{$progress['learning']}語、未学習{$progress['unlearned']}語";
    @endphp
    <section class="card flex items-center gap-5 p-5" aria-labelledby="progress-heading">
        <h2 id="progress-heading" class="sr-only">進み具合</h2>
        <x-ring-chart :total="$progress['total']" :label="$chartLabel" :segments="[
            ['value' => $progress['mastered'], 'color' => 'var(--app-primary)'],
            ['value' => $progress['learning'], 'color' => 'var(--app-chart-learning)'],
        ]">
            <p class="heading text-[26px] leading-none">{{ $progress['mastered'] }}<span class="text-[15px] text-ink-sub">/{{ $progress['total'] }}</span></p>
            <p class="mt-1 text-[11px] text-ink-sub">習得</p>
        </x-ring-chart>

        <dl class="flex flex-1 flex-col gap-2.5 text-sm">
            @foreach ([
                ['label' => '習得済み', 'value' => $progress['mastered'], 'dot' => 'bg-primary'],
                ['label' => '学習中', 'value' => $progress['learning'], 'dot' => 'bg-chart-learning'],
                ['label' => '未学習', 'value' => $progress['unlearned'], 'dot' => 'bg-chart-rest'],
            ] as $row)
                <div class="flex items-center gap-2">
                    <span class="size-2.5 rounded-full {{ $row['dot'] }}" aria-hidden="true"></span>
                    <dt class="flex-1">{{ $row['label'] }}</dt>
                    <dd class="font-bold">{{ $row['value'] }}語</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- クイズのボタン --}}
    <div class="flex flex-col gap-2.5">
        @if ($hasPausedQuiz)
            <a href="{{ route('quiz.resume') }}" class="btn-primary">
                <x-icon name="play" class="size-5" :stroke="2.2" />
                続きから（{{ $pausedNext }} / {{ $pausedTotal }}問）
            </a>
            <a href="{{ route('quiz.start') }}" class="btn-secondary"
               onclick="return confirm('中断中の問題があります。新しく始めると中断中のデータは失われますが、よろしいですか？');">
                新しく始める
            </a>
        @else
            <a href="{{ route('quiz.start') }}" class="btn-primary">
                <x-icon name="play" class="size-5" :stroke="2.2" />
                クイズを始める
            </a>
        @endif
    </div>

    {{-- 苦手な単語（データがなければ表示しない） --}}
    @if ($weakSigns->isNotEmpty())
        <section class="flex flex-col gap-3" aria-labelledby="weak-heading">
            <div class="flex items-baseline justify-between">
                <h2 id="weak-heading" class="heading text-[17px]">苦手な単語</h2>
                <a href="{{ route('progress.weak-words') }}" class="link inline-flex min-h-11 items-center text-sm">すべて見る</a>
            </div>
            <ul class="grid grid-cols-2 gap-3 rounded-[20px] bg-accent-surface p-3">
                @foreach ($weakSigns as $weak)
                    @php $word = $weak['sign']->words->pluck('word')->implode(' / '); @endphp
                    <li class="flex flex-col gap-2 rounded-2xl border border-line bg-card p-2.5">
                        {{-- 2コマの横長の画像も切れないよう contain で表示する --}}
                        <img src="{{ asset('storage/' . $weak['sign']->image_path) }}" alt="手話のイラスト：{{ $word }}"
                             class="aspect-[4/3] w-full rounded-[10px] bg-illust-bg object-contain" loading="lazy">
                        <p class="text-[15px] font-bold">{{ $word }}</p>
                        <p><span class="pill">{{ $weak['misses'] }}回まちがえ</span></p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
