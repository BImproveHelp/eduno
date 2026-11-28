@props(['item'])

@if (isset($item['route']))
    @php
        $active = request()->routeIs($item['route']);
        $href = $active && isset($item['fragment']) ? '' : route($item['route']);
        $href .= isset($item['fragment']) ? '#'.$item['fragment'] : '';
    @endphp
    <a href="{{ $href }}" class="nav-link {{ $active ? 'is-active' : '' }}" @if ($active) aria-current="page" @endif>
        @isset($item['icon']) <x-icon :name="$item['icon']" /> @endisset
        <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
    </a>
@else
    <button type="button" disabled title="Coming soon" class="nav-link w-full cursor-not-allowed text-left disabled:text-gray-500 disabled:hover:bg-transparent">
        @isset($item['icon']) <x-icon :name="$item['icon']" /> @endisset
        <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
        <x-icon name="lock" class="size-3.5" />
    </button>
@endif
