@extends('layouts.app')

@section('title', '結果')

@section('content')
@php
    $rate = $total > 0 ? (int) round($correct / $total * 100) : 0;
    [$praise, $praiseSub] = match (true) {
        $total > 0 && $correct === $total => ['全問正解！', 'すばらしい！ この調子で続けましょう'],
        $rate >= 80 => ['よくできました！', 'あと少しで全問正解です'],
        $rate >= 50 => ['いい調子です！', 'まちがえた単語を復習しましょう'],
        default => ['おつかれさまでした！', 'くり返すと、少しずつ覚えられます'],
    };
@endphp
<div class="flex flex-col gap-5">

    {{-- 点数 --}}
    <section class="card flex flex-col items-center gap-3 px-5 pb-6 pt-7 text-center" aria-labelledby="result-heading">
        <p class="text-[13px] tracking-[0.04em] text-ink-sub">クイズの結果</p>
        <x-ring-chart :total="$total" :size="148" :stroke="14" rounded
                      :label="'全' . $total . '問中 ' . $correct . '問正解、正解率' . $rate . '%'"
                      :segments="[['value' => $correct, 'color' => 'var(--app-primary)']]">
            <p class="heading text-[34px] leading-none">{{ $correct }}<span class="text-lg text-ink-sub"> / {{ $total }}</span></p>
            <p class="mt-1.5 text-xs text-ink-sub">正解率 {{ $rate }}%</p>
        </x-ring-chart>
        <h1 id="result-heading" class="heading text-[22px]">{{ $praise }}</h1>
        <p class="text-sm text-ink-sub">{{ $praiseSub }}</p>
    </section>

    {{-- まちがえた単語 --}}
    @if ($mistakes->isNotEmpty())
        <section class="flex flex-col gap-3" aria-labelledby="mistakes-heading">
            <h2 id="mistakes-heading" class="heading text-[17px]">まちがえた単語</h2>
            <ul class="flex flex-col gap-2.5">
                @foreach ($mistakes as $mistake)
                    @php
                        $word = $mistake['sign']->words->pluck('word')->implode(' / ');
                    @endphp
                    <li class="card flex items-center gap-3.5 p-3">
                        <img src="{{ asset('storage/' . $mistake['sign']->image_path) }}" alt=""
                             class="size-16 shrink-0 rounded-xl bg-illust-bg object-contain" loading="lazy">
                        <div class="flex min-w-0 flex-col gap-1">
                            <p class="text-base font-bold">{{ $word }}</p>
                            {{-- 選んだ選択肢が削除・編集で消えているときは表示しない --}}
                            @if ($mistake['chosen'] !== null)
                                <p class="text-[13px] text-ng-ink">あなたの答え：{{ $mistake['chosen'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ボタン --}}
    <div class="flex flex-col gap-2.5">
        @if ($mistakes->isNotEmpty())
            <form method="POST" action="{{ route('quiz.review') }}">
                @csrf
                <button type="submit" class="btn-primary w-full">
                    <x-icon name="play" class="size-5" :stroke="2.2" />
                    まちがえた{{ $mistakes->count() }}語を復習
                </button>
            </form>
        @else
            <a href="{{ route('quiz.start') }}" class="btn-primary">
                <x-icon name="play" class="size-5" :stroke="2.2" />
                もう一度挑戦する
            </a>
        @endif
        <a href="{{ route('home') }}" class="btn-secondary">ホームへ戻る</a>
    </div>
</div>
@endsection
