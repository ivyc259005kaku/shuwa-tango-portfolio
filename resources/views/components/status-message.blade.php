{{-- 処理が終わったことのお知らせ（session の status） --}}
@if (session('status'))
    <p class="flex items-center gap-2 rounded-2xl border border-ok-line bg-ok-bg px-4 py-3 text-sm text-ok-ink" role="status">
        <x-icon name="check" class="size-5" />{{ session('status') }}
    </p>
@endif
