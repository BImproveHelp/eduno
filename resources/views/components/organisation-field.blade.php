@props(['name', 'label', 'type' => 'text', 'required' => false, 'value' => null, 'hint' => null])

<div {{ $attributes->class(['min-w-0']) }}>
    <label for="{{ $name }}" class="mb-1 block text-sm text-gray-600">
        {{ $label }} @if ($required) <span aria-hidden="true">*</span> @endif
    </label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="4" @required($required)
            data-validation-field class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600"
            aria-describedby="{{ $hint ? $name.'-hint ' : '' }}{{ $name }}-error"
            @error($name) aria-invalid="true" @enderror>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @required($required)
            data-validation-field class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600"
            aria-describedby="{{ $hint ? $name.'-hint ' : '' }}{{ $name }}-error"
            @error($name) aria-invalid="true" @enderror>
    @endif
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    <p id="{{ $name }}-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has($name)) hidden @endunless>@error($name){{ $message }}@enderror</p>
</div>
