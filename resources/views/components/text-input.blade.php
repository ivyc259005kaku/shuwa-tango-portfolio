{{-- ラベル付きの入力欄 --}}
@props(['name', 'label', 'type' => 'text', 'id' => null])
@php $id ??= $name; @endphp
<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-sm font-bold">{{ $label }}</label>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ old($name) }}"
           {{ $attributes->merge(['class' => 'field']) }}>
</div>
