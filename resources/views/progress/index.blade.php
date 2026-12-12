@extends('layouts.app')

@section('title', '進み具合')
@section('nav', 'progress')

@section('content')
<div class="flex flex-col gap-5">
    <header class="flex flex-col gap-1.5">
        <p class="text-[13px] tracking-[0.04em] text-ink-sub">手話単語学習</p>
        <h1 class="heading text-[23px]">進み具合</h1>
    </header>

    <section class="card flex flex-col items-center gap-2 p-6 text-center" aria-labelledby="progress-summary">
        <p id="progress-summary" class="heading text-[28px] leading-none">
            {{ $mastered }}<span class="text-base text-ink-sub"> / {{ $total }}語 習得済み</span>
        </p>
        <p class="text-sm text-ink-sub">全体の {{ $masteredPercent }}%</p>

        {{-- 進捗バー（習得済み＝青、学習中＝ピンク、残り＝下地） --}}
        <div class="mt-3 flex h-3 w-full overflow-hidden rounded-full bg-chart-rest" role="img"
             aria-label="習得済み{{ $mastered }}語、学習中{{ $learning }}語、未学習{{ $unlearned }}語">
            <div class="h-full bg-primary" style="width: {{ $masteredPercent }}%"></div>
            <div class="h-full bg-chart-learning" style="width: {{ $learningPercent }}%"></div>
        </div>
    </section>

    {{-- 内訳 --}}
    <dl class="card divide-y divide-line">
        @foreach ([
            ['label' => '習得済み', 'value' => $mastered, 'dot' => 'bg-primary'],
            ['label' => '学習中', 'value' => $learning, 'dot' => 'bg-chart-learning'],
            ['label' => '未学習', 'value' => $unlearned, 'dot' => 'bg-chart-rest'],
        ] as $row)
            <div class="flex items-center gap-3 px-5 py-4">
                <span class="size-3 rounded-full {{ $row['dot'] }}" aria-hidden="true"></span>
                <dt class="flex-1">{{ $row['label'] }}</dt>
                <dd class="font-bold">{{ $row['value'] }}語</dd>
            </div>
        @endforeach
    </dl>

    <div class="flex flex-col gap-2.5">
        <a href="{{ route('progress.weak-words') }}" class="btn-secondary">
            苦手な単語を見る
            <x-icon name="chevron-right" class="size-5" />
        </a>
    </div>
</div>
@endsection
