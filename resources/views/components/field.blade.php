@props([
    'id', 'label', 'model', 'type' => 'text', 'required' => false, 'options' => null, 'placeholder' => null,
    'maxlength' => null, 'hint' => null, 'live' => false, 'rows' => 3, 'disabled' => false,
])

@php
    $describedBy = trim(($hint ? $id.'-hint ' : '').$id.'-error');
    $inputClass = 'w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600 disabled:bg-gray-100';
@endphp

<div {{ $attributes->only('class') }} wire:key="field-{{ $id }}">
    <label for="{{ $id }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
    @if ($options !== null)
        <select id="{{ $id }}" @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif @required($required) @disabled($disabled)
            aria-describedby="{{ $describedBy }}" @error($model) aria-invalid="true" @enderror class="{{ $inputClass }}">
            <option value="">{{ $placeholder ?? 'Select '.strtolower($label) }}</option>
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" wire:key="{{ $id }}-option-{{ $value }}">{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" wire:model="{{ $model }}" rows="{{ $rows }}" @if ($maxlength) maxlength="{{ $maxlength }}" @endif @required($required) @disabled($disabled)
            aria-describedby="{{ $describedBy }}" @error($model) aria-invalid="true" @enderror class="{{ $inputClass }}"></textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif @if ($maxlength) maxlength="{{ $maxlength }}" @endif @required($required) @disabled($disabled)
            {{ $attributes->only(['min', 'max', 'step', 'autocomplete', 'inputmode']) }}
            aria-describedby="{{ $describedBy }}" @error($model) aria-invalid="true" @enderror class="{{ $inputClass }}">
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    <p id="{{ $id }}-error" role="alert" class="mt-1 text-xs text-red-600">@error($model){{ $message }}@enderror</p>
</div>
