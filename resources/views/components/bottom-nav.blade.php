{{-- 下の固定メニュー（高さ72px）。今いるページは青い文字と aria-current="page" --}}
<nav aria-label="メインメニュー"
     class="fixed inset-x-0 bottom-0 z-40 mx-auto grid h-[72px] max-w-[430px] grid-cols-4 border-t border-line bg-card pb-[env(safe-area-inset-bottom)]">
    @foreach ($items() as $item)
        @php $isCurrent = $item['key'] === $current; @endphp
        <a href="{{ $item['url'] }}"
           @if ($isCurrent) aria-current="page" @endif
           class="flex flex-col items-center justify-center gap-1 text-[11px] {{ $isCurrent ? 'font-bold text-primary-text' : 'text-ink-sub hover:text-ink' }}">
            <x-icon :name="$item['icon']" />
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
