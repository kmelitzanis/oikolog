{{--
    The phone's floating tab bar, the menu behind its last tab and the "+".
    Four labelled tabs: everything else is one tap away in the menu.
--}}
@php
    $qa = $quickActions;
    $listUrl = $qa['list'] ? route('shopping-list.show', $qa['list']) : route('shopping-list.index');
    $on = 'bg-slate-900 text-white dark:bg-white dark:text-slate-900';
    $off = 'text-gray-700 dark:text-slate-300';
    $tab = 'relative min-w-0 h-[52px] rounded-full flex flex-col items-center justify-center gap-px text-xs font-medium tracking-[-0.01em]';
    $isMenuPage = ! request()->routeIs('dashboard', 'dashboard.month', 'bills.*', 'shopping-list.*');
@endphp

<x-sheet name="menu" tabs :title="__('messages.menu')">
    <div data-live="menu" class="space-y-3.5">
        @php
            $attention = $qa['reminders'];
            $groups = [
                __('messages.menu_money') => [
                    ['expenses.index', 'shopping_bag', __('messages.expenses_menu'), $qa['purchases'] > 0 ? __('messages.this_month_sum', ['amount' => money($qa['purchases'])]) : ''],
                    ['income.index', 'account_balance_wallet', __('messages.wallets_and_income'), ''],
                    ['reports.index', 'insights', __('messages.reports'), ''],
                ],
                __('messages.menu_home') => [
                    ['vehicles.index', 'directions_car', __('messages.vehicles'), $attention ? trans_choice('messages.reminders_waiting', $attention, ['count' => $attention]) : '', $attention > 0],
                    ['recipes.index', 'restaurant_menu', __('messages.recipes'), ''],
                    ['shopping-list.index', 'shopping_cart', __('messages.all_lists'), ''],
                ],
                __('messages.menu_you') => [
                    ['family.index', 'group', __('messages.family'), ''],
                    ['settings', 'settings', __('messages.settings'), ''],
                ],
            ];
        @endphp
        @foreach($groups as $title => $links)
            <section>
                <h3 class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-1.5">{{ $title }}</h3>
                <div class="rounded-3xl bg-gray-100 dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700 overflow-hidden">
                    @foreach($links as [$route, $icon, $label, $info])
                        <a href="{{ route($route) }}" class="flex items-center gap-3 h-[54px] pl-[18px] pr-3 text-gray-900 dark:text-white">
                            <span class="material-icons-round text-[22px]" aria-hidden="true">{{ $icon }}</span>
                            <span class="shrink-0 text-base font-medium tracking-[-0.015em]">{{ $label }}</span>
                            <span class="flex-1 min-w-0 truncate text-right text-sm tabular-nums {{ ($links[$loop->index][4] ?? false) ? 'text-red-700 dark:text-red-300' : 'text-gray-500 dark:text-slate-400' }}">{{ $info }}</span>
                            <span class="material-icons-round text-xl text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    @include('partials.account-links')
</x-sheet>

<x-sheet name="add" tabs>
    <h2 class="text-[1.5625rem] leading-tight font-medium tracking-[-0.035em] text-gray-900 dark:text-white px-1">{{ __('messages.add_what') }}</h2>
    <div class="grid grid-cols-2 gap-2" data-live="add">
        @php
            $tiles = [
                ['sheet', 'purchase', 'shopping_bag', __('messages.add_purchase'), __('messages.fab_purchase_sub')],
                ['href', $listUrl . '#add', 'shopping_cart', __('messages.add_to_list_short'), $qa['list'] ? trans_choice('messages.list_waiting', $qa['list']->pending_items_count, ['count' => $qa['list']->pending_items_count, 'list' => $qa['list']->name]) : __('messages.new_list')],
                ['href', route('bills.index'), 'check_circle', __('messages.add_payment'), trans_choice('messages.fab_pay_count', $qa['bills']->count(), ['count' => $qa['bills']->count()])],
                ['sheet', 'income', 'savings', __('messages.add_income_short'), $qa['incomes']->isEmpty() ? __('messages.add_income_sub') : trans_choice('messages.fab_income_count', $qa['incomes']->count(), ['count' => $qa['incomes']->count()])],
                $qa['vehicles']->isEmpty()
                    ? ['href', route('vehicles.create'), 'local_gas_station', __('messages.fuel_short'), __('messages.add_vehicle')]
                    : ['sheet', 'fuel', 'local_gas_station', __('messages.fuel_short'), $qa['vehicles']->pluck('name')->take(2)->join(', ')],
                ['href', route('bills.create'), 'receipt_long', __('messages.add_bill_short'), __('messages.add_bill_sub')],
            ];
        @endphp
        @foreach($tiles as [$kind, $to, $icon, $title, $sub])
            @php $tile = 'min-w-0 h-[122px] rounded-[26px] pt-4 px-[18px] pb-3.5 flex flex-col justify-between text-left ' . ($loop->first ? 'bg-amber-500 text-slate-900' : 'bg-gray-100 dark:bg-slate-800 text-gray-900 dark:text-white'); @endphp
            <{!! $kind === 'href' ? 'a href="' . e($to) . '"' : 'button type="button" x-data @click="$dispatch(\'open-sheet\', \'' . $to . '\')"' !!} class="{{ $tile }}">
                <span class="material-icons-round text-[26px] self-end" aria-hidden="true">{{ $icon }}</span>
                <span class="min-w-0">
                    <span class="block text-[1.0625rem] font-medium tracking-[-0.03em] truncate">{{ $title }}</span>
                    <span class="block text-[0.8125rem] truncate {{ $loop->first ? '' : 'text-gray-500 dark:text-slate-400' }}">{{ $sub }}</span>
                </span>
            </{{ $kind === 'href' ? 'a' : 'button' }}>
        @endforeach
    </div>
</x-sheet>

<nav aria-label="{{ __('messages.main_menu') }}" x-data="{ sheet: null }"
     @open-sheet.window="sheet = ['menu', 'add'].includes($event.detail) ? $event.detail : null"
     @close-sheets.window="sheet = null" @keydown.escape.window="sheet = null"
     class="lg:hidden fixed z-40 inset-x-3 bottom-[calc(0.875rem+env(safe-area-inset-bottom))] h-16 p-[5px] rounded-full
            grid grid-cols-[minmax(0,1fr)_minmax(0,1.45fr)_60px_minmax(0,1fr)_minmax(0,1fr)] items-center gap-0.5
            bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-600 shadow-[0_12px_32px_rgba(12,12,14,0.16)]">
    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard', 'dashboard.month')) aria-current="page" @endif
       class="{{ $tab }}" :class="! sheet && {{ request()->routeIs('dashboard', 'dashboard.month') ? 'true' : 'false' }} ? '{{ $on }}' : '{{ $off }}'">
        <span class="material-icons-round text-[21px] leading-none" aria-hidden="true">home</span><span>{{ __('messages.nav_home') }}</span></a>
    <a href="{{ route('bills.index') }}" @if(request()->routeIs('bills.*')) aria-current="page" @endif
       class="{{ $tab }}" :class="! sheet && {{ request()->routeIs('bills.*') ? 'true' : 'false' }} ? '{{ $on }}' : '{{ $off }}'">
        <span class="material-icons-round text-[21px] leading-none" aria-hidden="true">receipt_long</span><span class="max-[375px]:tracking-[-0.045em]">{{ __('messages.bills') }}</span>
        <span data-live="badge-phone" class="absolute top-0.5 left-[calc(50%+4px)]"><x-nav-badge :count="$overdueBillCount ?? 0" class="!min-w-[18px] !h-[18px]" /></span></a>
    <button type="button" @click="sheet === 'add' ? $dispatch('close-sheets') : $dispatch('open-sheet', 'add')"
            :aria-label="sheet === 'add' ? @js(__('messages.close')) : @js(__('messages.add'))" aria-label="{{ __('messages.add') }}" :aria-expanded="sheet === 'add'"
            class="justify-self-center w-[52px] h-[52px] rounded-full bg-amber-500 text-slate-900 flex items-center justify-center">
        <span class="material-icons-round text-[26px] transition-transform" :class="sheet === 'add' && 'rotate-45'" aria-hidden="true">add</span></button>
    <a href="{{ $listUrl }}" @if(request()->routeIs('shopping-list.*')) aria-current="page" @endif
       class="{{ $tab }}" :class="! sheet && {{ request()->routeIs('shopping-list.*') ? 'true' : 'false' }} ? '{{ $on }}' : '{{ $off }}'">
        <span class="material-icons-round text-[21px] leading-none" aria-hidden="true">shopping_cart</span><span>{{ __('messages.nav_lists') }}</span></a>
    <button type="button" @click="sheet === 'menu' ? $dispatch('close-sheets') : $dispatch('open-sheet', 'menu')" :aria-expanded="sheet === 'menu'"
            class="{{ $tab }}" :class="sheet === 'menu' || (! sheet && {{ $isMenuPage ? 'true' : 'false' }}) ? '{{ $on }}' : '{{ $off }}'">
        <span class="material-icons-round text-[21px] leading-none" aria-hidden="true">menu</span><span>{{ __('messages.menu') }}</span></button>
</nav>
