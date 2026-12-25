{{-- The computer's top bar: seven words, search, what is waiting, and you. --}}
@php
    $qa = $quickActions;
    $links = [
        ['dashboard', __('messages.nav_home'), ['dashboard', 'dashboard.month']],
        ['bills.index', __('messages.bills'), ['bills.*']],
        ['expenses.index', __('messages.expenses_menu'), ['expenses.*']],
        ['shopping-list.index', __('messages.nav_lists'), ['shopping-list.*', 'products.*']],
        ['income.index', __('messages.accounts'), ['income.*', 'accounts.*']],
        ['vehicles.index', __('messages.vehicles'), ['vehicles.*']],
    ];
    $more = [
        ['reports.index', 'insights', __('messages.reports'), ['reports.*']],
        ['recipes.index', 'restaurant_menu', __('messages.recipes'), ['recipes.*']],
        ['family.index', 'group', __('messages.family'), ['family.*']],
        ['settings', 'settings', __('messages.settings'), ['settings', 'admin.*', 'translations.*']],
    ];
    $moreOn = request()->routeIs(...array_merge(...array_column($more, 3)));
    $on = 'bg-slate-900 text-white dark:bg-white dark:text-slate-900';
    $off = 'text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-slate-700';
    $item = 'h-11 px-3 xl:px-[18px] rounded-full text-[0.9375rem] font-medium flex items-center gap-1.5 whitespace-nowrap transition';
    $drop = 'absolute z-50 top-[calc(100%+0.75rem)] rounded-[26px] bg-white dark:bg-slate-800 shadow-[0_16px_48px_rgba(12,12,14,0.18)] dark:ring-1 dark:ring-slate-600 p-2';
    $circle = 'relative w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center hover:bg-gray-200 dark:hover:bg-slate-600 transition';
    $waiting = $qa['bills']->count() + $qa['incomes']->count();
@endphp
<header class="hidden lg:flex items-center justify-between gap-2 p-2 rounded-full bg-white dark:bg-slate-800">
    <a href="{{ route('dashboard') }}" class="h-11 px-3.5 flex items-center" aria-label="Oikolog"><x-logo /></a>
    <nav class="flex items-center gap-0.5 xl:gap-1" aria-label="{{ __('messages.main_menu') }}">
        @foreach($links as [$route, $label, $match])
            <a href="{{ route($route) }}" @if(request()->routeIs(...$match)) aria-current="page" @endif class="{{ $item }} {{ request()->routeIs(...$match) ? $on : $off }}">{{ $label }}@if($route === 'bills.index')<span data-live="badge-desk"><x-nav-badge :count="$overdueBillCount ?? 0" /></span>@endif</a>
        @endforeach
        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" :aria-expanded="open" class="{{ $item }} !pr-2.5 {{ $moreOn ? $on : $off }}">{{ __('messages.nav_more') }}<span class="material-icons-round text-lg" aria-hidden="true">expand_more</span></button>
            <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="{{ $drop }} right-0 w-60">
                @foreach($more as [$route, $icon, $label, $match])
                    <a href="{{ route($route) }}" @if(request()->routeIs(...$match)) aria-current="page" @endif class="flex items-center gap-3 h-12 px-4 rounded-full text-[0.9375rem] font-medium text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-slate-700 {{ request()->routeIs(...$match) ? 'bg-gray-100 dark:bg-slate-700' : '' }}"><span class="material-icons-round text-xl" aria-hidden="true">{{ $icon }}</span>{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </nav>
    <div class="flex items-center gap-1.5">
        <button type="button" x-data @click="$dispatch('open-sheet', 'search')" aria-label="{{ __('messages.search_everywhere') }}" class="{{ $circle }}"><span class="material-icons-round text-xl" aria-hidden="true">search</span></button>
        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="{{ __('messages.waiting_for_you') }}" class="{{ $circle }}"><span class="material-icons-round text-xl" aria-hidden="true">notifications</span><span data-live="bell">@if($waiting)<span class="absolute top-2.5 right-2.5 w-2 h-2 rounded-full bg-red-600"></span>@endif</span></button>
            <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="{{ $drop }} right-0 w-[400px] !p-4" data-live="waiting">
                <h2 class="text-lg font-medium tracking-[-0.02em] text-gray-900 dark:text-white mb-1">{{ __('messages.waiting_for_you') }}</h2>
                @foreach($qa['bills'] as $bill)<x-bill-row :bill="$bill" />@endforeach
                @foreach($qa['incomes'] as $income)<x-income-row :income="$income" />@endforeach
                @if(! $waiting)<p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 py-2">{{ __('messages.nothing_waiting') }}</p>@endif
            </div>
        </div>
        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="{{ auth()->user()->name }}" class="block rounded-full">@include('partials.avatar', ['user' => auth()->user(), 'size' => 'w-11 h-11'])</button>
            <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="{{ $drop }} right-0 w-72 !p-4 space-y-3">
                <a href="{{ route('settings') }}" class="block text-base font-medium text-gray-900 dark:text-white truncate">{{ auth()->user()->name }}<span class="block text-sm font-normal text-gray-500 dark:text-slate-400">{{ __('messages.settings') }}</span></a>
                @include('partials.account-links')
            </div>
        </div>
    </div>
</header>
