{{--
    クイズの1問ぶんの画面（回答前・回答後で共通）
    - $selectedId が null なら回答前（選択肢はボタン）、値があれば回答後（正解・選んだ答えを色で示し、下に結果パネル）
--}}
@props(['sign', 'options', 'current', 'total', 'selectedId' => null, 'isCorrect' => null, 'correctWord' => null, 'isLast' => false])
@php
    $answered = $selectedId !== null;
    $percent = $total > 0 ? round($current / $total * 100, 1) : 0;
    $isWide = $sign->isWideImage();
@endphp
<div class="-mt-3 flex flex-1 flex-col gap-3.5">

    {{-- 上部：ホームへ戻るボタンと進み具合 --}}
    <div class="flex items-center gap-3">
        {{-- ホームへ戻る（途中経過は今の中断の仕組み＝POST /quiz/pause で保存する） --}}
        <form method="POST" action="{{ route('quiz.pause') }}">
            @csrf
            <button type="submit" aria-label="ホームへ戻る（途中から再開できます）"
                    class="flex h-11 items-center gap-1.5 rounded-full bg-track pl-3 pr-4 text-sm font-bold text-ink hover:bg-line">
                <x-icon name="home" class="size-5" />
                ホーム
            </button>
        </form>
        <div class="flex flex-1 flex-col gap-1.5">
            <p class="flex justify-between text-[13px] text-ink-sub">
                <span>問題</span>
                <span><span class="sr-only">全{{ $total }}問中 </span><b class="text-[15px] text-ink">{{ $current }}</b> / {{ $total }}</span>
            </p>
            <div class="h-2 overflow-hidden rounded bg-line" role="progressbar" aria-label="クイズの進み具合"
                 aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $current }}">
                <div class="h-full rounded bg-primary" style="width: {{ $percent }}%"></div>
            </div>
        </div>
    </div>

    {{--
        イラスト（alt に答えを書かない）
        - 2コマの横長の画像：枠を 2:1 にして余白をなくす
        - 1コマの画像：画面の高さに合わせて 300〜360px（選択肢が画面の下に収まる範囲）
    --}}
    <div @class([
            'flex items-center justify-center overflow-hidden rounded-[20px] border border-line bg-illust-bg',
            'aspect-[2/1] w-full' => $isWide,
            'h-[clamp(300px,calc(100dvh-400px),360px)]' => ! $isWide,
        ])>
        <img src="{{ asset('storage/' . $sign->image_path) }}" alt="手話のイラスト（問{{ $current }}）"
             class="h-full w-full object-contain">
    </div>

    <h1 class="flex items-center gap-2.5">
        <span class="pill">問{{ $current }}</span>
        <span class="heading text-lg">この手話の意味は？</span>
    </h1>

    @if (! $answered)
        {{-- 回答前：4つのボタン（押すと送信） --}}
        <form method="POST" action="{{ route('quiz.answer') }}" class="flex flex-col gap-2">
            @csrf
            @foreach ($options as $option)
                <button type="submit" name="option_id" value="{{ $option->id }}"
                        class="h-13 rounded-[14px] border-[1.5px] border-line bg-card px-4 text-left text-base text-ink hover:border-primary-line hover:bg-surface">
                    {{ $option->word }}
                </button>
            @endforeach
        </form>
    @else
        {{-- 回答後：正解は緑＋チェック、選んだまちがいは赤系、それ以外は薄い文字 --}}
        <ul class="flex flex-col gap-2" aria-label="選択肢と正解">
            @foreach ($options as $option)
                @php
                    $isAnswer = $option->is_correct;
                    $isSelected = $option->id === $selectedId;
                @endphp
                <li @class([
                        'flex h-13 items-center justify-between rounded-[14px] px-4 text-base',
                        'border-2 border-ok-line bg-ok-bg font-bold text-ok-ink' => $isAnswer,
                        'border-2 border-ng-line bg-ng-bg font-bold text-ng-ink' => $isSelected && ! $isAnswer,
                        'border-[1.5px] border-line bg-card text-ink-muted' => ! $isAnswer && ! $isSelected,
                    ])>
                    <span>
                        {{ $option->word }}
                        @if ($isAnswer)<span class="sr-only">（正解）</span>@endif
                        @if ($isSelected)<span class="sr-only">（あなたの答え）</span>@endif
                    </span>
                    @if ($isAnswer)
                        <x-icon name="check" class="size-[22px]" :stroke="2.6" />
                    @elseif ($isSelected)
                        <x-icon name="close" class="size-5" :stroke="2.4" />
                    @endif
                </li>
            @endforeach
        </ul>

        {{-- 結果パネル --}}
        <div class="mt-auto flex items-center gap-3 rounded-[18px] border border-line bg-card py-3.5 pl-[18px] pr-3.5" role="status">
            <div @class(['flex size-9 shrink-0 items-center justify-center rounded-full text-white', 'bg-ok-line' => $isCorrect, 'bg-ng-line' => ! $isCorrect])>
                <x-icon :name="$isCorrect ? 'check' : 'close'" class="size-5" :stroke="2.8" />
            </div>
            <div class="flex-1">
                @if ($isCorrect)
                    <p class="heading text-[17px] text-ok-ink">正解！</p>
                    <p class="text-[13px] text-ink-sub">この調子で続けましょう</p>
                @else
                    <p class="heading text-[17px] text-ng-ink">おしい！</p>
                    <p class="text-[13px] text-ink-sub">正解は「{{ $correctWord }}」</p>
                @endif
            </div>
            <a href="{{ route('quiz.next') }}"
               class="inline-flex h-12 shrink-0 items-center rounded-[14px] bg-primary px-[22px] text-base font-bold text-white hover:bg-primary-press">
                {{ $isLast ? '結果を見る' : '次へ' }}
            </a>
        </div>
    @endif
</div>
