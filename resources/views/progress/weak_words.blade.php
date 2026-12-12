@extends('layouts.app')

@section('title', '苦手な単語')
@section('nav', 'progress')

@section('content')
<div class="flex flex-col gap-5">
    <header class="flex flex-col gap-1.5">
        <a href="{{ route('progress.index') }}" class="link -ml-1 inline-flex min-h-11 w-fit items-center gap-1 text-sm">
            <x-icon name="chevron-left" class="size-4" />進み具合へ戻る
        </a>
        <h1 class="heading text-[23px]">苦手な単語</h1>
        <p class="text-sm text-ink-sub">前回まちがえた単語です（タップするとイラストが開きます）</p>
    </header>

    @if ($weakSigns->isEmpty())
        <p class="card px-5 py-8 text-center text-ink-sub">苦手な単語はありません。</p>
    @else
        <ul class="flex flex-col gap-2.5">
            @foreach ($weakSigns as $weak)
                @php
                    $sign = $weak['sign'];
                    $word = $sign->words->pluck('word')->implode(' / ');
                @endphp
                <li class="card overflow-hidden">
                    <button type="button" onclick="toggleSign({{ $sign->id }})" aria-expanded="false"
                            aria-controls="sign-{{ $sign->id }}" id="toggle-{{ $sign->id }}"
                            class="flex min-h-14 w-full items-center gap-3 px-4 py-3 text-left">
                        <span class="flex-1 text-base font-bold">{{ $word }}</span>
                        <span class="pill">{{ $weak['misses'] }}回まちがえ</span>
                        <x-icon name="chevron-right" id="arrow-{{ $sign->id }}" class="size-5 text-ink-sub transition-transform" />
                    </button>

                    <div id="sign-{{ $sign->id }}" class="hidden border-t border-line p-4 text-center">
                        <img src="{{ asset('storage/' . $sign->image_path) }}" alt="手話のイラスト：{{ $word }}"
                             class="mx-auto max-h-64 w-full rounded-xl bg-illust-bg object-contain" loading="lazy">
                        @if ($sign->source)
                            <p class="mt-2 text-xs text-ink-sub">出典：{{ $sign->source }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>

<script>
function toggleSign(id) {
    const panel = document.getElementById('sign-' + id);
    const button = document.getElementById('toggle-' + id);
    const arrow = document.getElementById('arrow-' + id);
    const isHidden = panel.classList.toggle('hidden');
    button.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    arrow.classList.toggle('rotate-90', !isHidden);
}
</script>
@endsection
