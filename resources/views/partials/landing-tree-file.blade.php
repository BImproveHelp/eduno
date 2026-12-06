<div class="relative flex items-center gap-1.5 rounded py-1.5 pl-6 pr-2 hover:bg-gray-100 sm:py-1 sm:pl-7">
    <x-icon name="file" class="size-4 text-gray-500" />
    @isset($feature['route'])
        <a href="{{ route($feature['route']).(isset($feature['fragment']) ? '#'.$feature['fragment'] : '') }}" class="min-w-0 flex-1 break-words after:absolute after:inset-0 after:rounded hover:underline hover:underline-offset-4 sm:truncate">{{ $feature['label'] }}</a>
        <span class="hidden shrink-0 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600 sm:inline">Available</span>
        <x-icon name="check" class="size-4 text-gray-600 sm:hidden" />
        <span class="sr-only sm:hidden">Available</span>
    @else
        <span class="min-w-0 flex-1 break-words text-gray-500 sm:truncate">{{ $feature['label'] }}</span>
        <x-icon name="lock" class="size-4 text-gray-400" />
        <span class="sr-only">Coming soon</span>
    @endisset
</div>
