{{-- 入力エラーの一覧（$bag で名前付きのエラーバッグを指定できる） --}}
@props(['bag' => 'default'])
@php $messages = $errors->getBag($bag)->all(); @endphp
@if ($messages)
    <div class="flex gap-2 rounded-2xl border border-ng-line bg-ng-bg px-4 py-3 text-sm text-ng-ink" role="alert">
        <x-icon name="alert" class="mt-0.5 size-5" />
        <ul class="flex flex-col gap-1">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
