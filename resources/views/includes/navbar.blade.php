@php
    $groups = auth()->user()->navigationGroups();
    $routeName = (string) request()->route()?->getName();
    $activeGroup = request()->routeIs('organisation.*')
        ? 'organisation'
        : (collect(\App\Models\User::modulesForRoute($routeName))->first(fn ($module) => isset($groups[$module])) ?? 'dashboard');
    if (! isset($groups[$activeGroup])) {
        $activeGroup = 'dashboard';
    }
@endphp

<nav aria-label="Menu groups" class="z-30 flex min-h-0 w-16 shrink-0 flex-col items-center border-r border-gray-300 bg-gray-100 py-3">
    <div class="flex min-h-0 w-full flex-1 flex-col items-center gap-2 overflow-y-auto">
        @foreach ($groups as $groupId => $group)
            <button type="button" class="group-button shrink-0 {{ $groupId === $activeGroup ? 'is-active' : '' }}" data-nav-group="{{ $groupId }}" aria-label="{{ $group['label'] }}" aria-controls="nav-{{ $groupId }}" aria-pressed="{{ $groupId === $activeGroup ? 'true' : 'false' }}" data-tooltip="{{ $group['label'] }}">
                <x-icon :name="$group['icon']" />
            </button>
        @endforeach
    </div>
    <div class="flex shrink-0 flex-col items-center gap-2 pt-4">
        <a href="{{ route('help') }}" aria-label="Help" data-tooltip="Help" @if (request()->routeIs('help')) aria-current="page" @endif class="group-button"><x-icon name="help" /></a>
        <a href="{{ route('profile.edit') }}" aria-label="Your profile" data-tooltip="Your profile" class="group-button text-sm">{{ auth()->user()->initials() }}</a>
    </div>
    <div data-rail-tooltip role="tooltip" hidden
        class="pointer-events-none fixed z-50 -translate-y-1/2 rounded bg-gray-900 px-2.5 py-1.5 text-sm font-medium whitespace-nowrap text-white shadow-lg transition-opacity duration-150 starting:opacity-0 motion-reduce:transition-none">
                <span class="absolute top-1/2 -left-1 size-2 -translate-y-1/2 rotate-45 bg-gray-900" aria-hidden="true"></span>
        <span data-rail-tooltip-label class="relative"></span>
    </div>
</nav>

<aside id="dashboard-navigation" class="dashboard-navigation z-20 flex w-56 shrink-0 flex-col overflow-y-auto border-r border-gray-300 bg-white p-3">
    <p data-nav-title class="px-3 py-2 font-semibold">{{ $groups[$activeGroup]['label'] }}</p>
    <p class="px-3 text-xs text-gray-500">Locked items are coming soon.</p>
    @foreach ($groups as $groupId => $group)
        <nav id="nav-{{ $groupId }}" tabindex="-1" aria-label="{{ $group['label'] }} navigation" class="mt-2 flex flex-col gap-1" @if ($groupId !== $activeGroup) hidden @endif>
            @foreach ($group['items'] as $item)
                @if (isset($item['children']))
                    <details class="nav-disclosure group" @if (collect($item['children'])->contains(fn ($child) => isset($child['route']) && request()->routeIs($child['route']))) open @endif>
                        <summary class="nav-link list-none cursor-pointer">
                            <x-icon :name="$item['icon']" />
                            <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
                            <x-icon name="chevron" class="size-3.5 transition-transform group-open:rotate-90" />
                        </summary>
                        <div class="ml-5 flex flex-col gap-1 border-l border-gray-300 py-1 pl-3">
                            @foreach ($item['children'] as $child)
                                <x-sidebar-link :item="$child" />
                            @endforeach
                        </div>
                    </details>
                @else
                    <x-sidebar-link :item="$item" />
                @endif
            @endforeach
        </nav>
    @endforeach
    <div class="my-4 border-t border-gray-300"></div>
    <p class="px-3 text-sm text-gray-500">Account</p>
    <nav aria-label="Account shortcuts" class="mt-2 flex flex-col gap-1">
        <x-sidebar-link :item="['label' => 'Update profile', 'icon' => 'users', 'route' => 'profile.edit']" />
        <x-sidebar-link :item="['label' => 'Organisation information', 'icon' => 'settings', 'route' => 'organisation.edit']" />
        <x-sidebar-link :item="['label' => 'Application settings', 'icon' => 'sliders', 'route' => 'settings.application']" />
    </nav>
</aside>
