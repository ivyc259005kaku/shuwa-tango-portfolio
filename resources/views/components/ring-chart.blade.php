{{--
    SVG の輪グラフ
    segments: [['value' => 3, 'color' => 'var(--app-primary)'], ...]（total に対する割合で描く。残りは下地の色）
    中央の文字は slot に書く
--}}
@props(['segments' => [], 'total' => 0, 'size' => 104, 'stroke' => 11, 'rounded' => false, 'label' => null])
@php
    $r = ($size - $stroke) / 2 - 1;
    $c = 2 * M_PI * $r;
    $center = $size / 2;
    $offset = 0;
@endphp
<div {{ $attributes->merge(['class' => 'relative shrink-0']) }} style="width: {{ $size }}px; height: {{ $size }}px"
     @if ($label) role="img" aria-label="{{ $label }}" @endif>
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" aria-hidden="true" focusable="false">
        <circle cx="{{ $center }}" cy="{{ $center }}" r="{{ $r }}" fill="none" stroke="var(--app-track)" stroke-width="{{ $stroke }}"/>
        @if ($total > 0)
            @foreach ($segments as $segment)
                @php $length = $c * min(1, max(0, $segment['value'] / $total)); @endphp
                @if ($length > 0)
                    <circle cx="{{ $center }}" cy="{{ $center }}" r="{{ $r }}" fill="none" stroke="{{ $segment['color'] }}"
                            stroke-width="{{ $stroke }}" stroke-dasharray="{{ round($length, 2) }} {{ round($c, 2) }}"
                            stroke-dashoffset="{{ round(-$offset, 2) }}" transform="rotate(-90 {{ $center }} {{ $center }})"
                            @if ($rounded) stroke-linecap="round" @endif/>
                    @php $offset += $length; @endphp
                @endif
            @endforeach
        @endif
    </svg>
    <div class="absolute inset-0 flex flex-col items-center justify-center" aria-hidden="{{ $label ? 'true' : 'false' }}">
        {{ $slot }}
    </div>
</div>
