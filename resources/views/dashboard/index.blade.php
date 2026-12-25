@extends('layouts.app')
@section('title', __('messages.nav_home'))
@section('hero', '1')

{{--
    Home. One question first, "what is left to pay", answered as a figure and
    as a list where each bill is one tap. On a computer the month's spending,
    income and the shopping list sit beside it.
--}}
@section('content')
    @php
        $currency = auth()->user()->currency_code;
        $first = explode(' ', auth()->user()->name)[0];
        $today = \Illuminate\Support\Str::ucfirst(now()->translatedFormat('l j F'));
        // "Δεκέμβριος" on its own; the genitive comes with a day in front.
        $month = now()->translatedFormat('F');
        if (app()->getLocale() === 'el') $month = 'τον ' . rtrim($month, 'ς');
        $late = $pending->filter(fn ($b) => $b->status() === 'overdue')->count();
        $list = $quickActions['list'] ?? null;
        $card = 'lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:p-5';
        $tile = 'rounded-3xl lg:rounded-[30px] bg-gray-100 dark:bg-slate-800 lg:bg-white lg:dark:bg-slate-800 px-[18px] py-4 lg:p-5';
        $h2 = 'text-xl lg:text-[1.3125rem] font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $link = 'shrink-0 h-11 pl-4 pr-2 rounded-full bg-gray-100 dark:bg-slate-700 text-sm font-medium text-gray-900 dark:text-white flex items-center gap-0.5';
    @endphp

    {{-- ── Phone: the amber top ───────────────────────────────────────── --}}
    <x-hero class="!gap-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('settings') }}" aria-label="{{ __('messages.settings') }}" class="rounded-full">
                @if(auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" alt="" class="w-11 h-11 rounded-full object-cover">
                @else
                    <span class="w-11 h-11 rounded-full bg-white flex items-center justify-center font-semibold">{{ mb_strtoupper(mb_substr($first, 0, 1)) }}</span>
                @endif
            </a>
            <h1 class="flex-1 min-w-0 text-base font-medium leading-tight truncate">{{ __('messages.hello') }}, {{ $first }}<span class="block text-sm font-normal text-slate-900/85">{{ $today }}</span></h1>
            <button type="button" x-data @click="$dispatch('open-sheet', 'search')" aria-label="{{ __('messages.search_everywhere') }}" class="w-11 h-11 rounded-full bg-slate-900/10 border border-slate-900/10 flex items-center justify-center"><span class="material-icons-round text-xl" aria-hidden="true">search</span></button>
        </div>
        <a href="{{ route('dashboard.month') }}" class="flex flex-col items-center text-center pt-1">
            <span class="text-[0.9375rem] text-slate-900/85">{{ __('messages.left_for_month', ['month' => $month]) }}</span>
            <x-big-amount :value="$stats['month_outstanding']" :currency="$currency" quiet="text-slate-900/70" class="text-[3.375rem] leading-[1.12] !tracking-[-0.055em]" />
        </a>
        <div class="px-1 pb-0.5">
            <div class="flex justify-between gap-3 text-sm tabular-nums"><span>{{ __('messages.paid_so_far', ['amount' => money($stats['month_paid'], $currency)]) }}</span><span class="text-slate-900/85">{{ $stats['month_paid_pct'] }}%</span></div>
            <div class="mt-2.5 h-3.5 rounded-full bg-slate-900/15 overflow-hidden"><div class="h-full rounded-full bg-slate-900" style="width: {{ $stats['month_paid_pct'] }}%"></div></div>
        </div>
    </x-hero>

    {{-- ── Computer: greeting and shortcuts ───────────────────────────── --}}
    <div class="hidden lg:flex flex-wrap items-center justify-between gap-3.5 mb-5">
        <div class="pl-2">
            <h1 class="text-[2.625rem] leading-[1.1] font-normal tracking-[-0.05em] text-gray-900 dark:text-white">{{ __('messages.hello') }}, {{ $first }}</h1>
            <p class="mt-1 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ $today }}</p>
        </div>
        <div class="flex flex-wrap gap-2" x-data>
            @if(($quickActions['vehicles'] ?? collect())->isNotEmpty())
                <x-btn variant="outline" type="button" icon="local_gas_station" @click="$dispatch('open-sheet', 'fuel')">{{ __('messages.fuel_short') }}</x-btn>
            @endif
            <x-btn variant="outline" type="button" icon="savings" @click="$dispatch('open-sheet', 'income')">{{ __('messages.add_income_short') }}</x-btn>
            <x-btn variant="outline" :href="route('bills.create')" icon="receipt_long">{{ __('messages.add_bill') }}</x-btn>
            <x-btn type="button" icon="add" @click="$dispatch('open-sheet', 'purchase')">{{ __('messages.add_purchase') }}</x-btn>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-[1.25fr_1fr_0.95fr] gap-3 mt-3 lg:mt-0 items-start xl:items-stretch">

        {{-- ── To pay ─────────────────────────────────────────────────── --}}
        <section class="min-w-0 {{ $card }}">
            <div class="flex items-center justify-between gap-3 min-h-11 mb-1">
                <h2 class="{{ $h2 }}">{{ __('messages.to_pay') }}</h2>
                <div class="flex items-center gap-3">
                    @if($late)<span class="text-[0.9375rem] font-medium text-red-700 dark:text-red-300">{{ trans_choice('messages.late_count', $late, ['count' => $late]) }}</span>@endif
                    <a href="{{ route('bills.index') }}" class="{{ $link }} !hidden lg:!flex">{{ __('messages.all_bills_short') }}<span class="material-icons-round text-lg" aria-hidden="true">chevron_right</span></a>
                </div>
            </div>
            @forelse($pending as $bill)
                <x-bill-row :bill="$bill" class="lg:min-h-[58px]" />
            @empty
                <div class="flex items-center gap-3 py-4">
                    <span class="w-[42px] h-[42px] rounded-full bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center"><span class="material-icons-round" aria-hidden="true">check</span></span>
                    <span><span class="block text-base font-medium text-gray-900 dark:text-white">{{ __('messages.all_paid') }}</span><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.clear_until_next') }}</span></span>
                </div>
            @endforelse
        </section>

        <div class="min-w-0 flex flex-col gap-3">
            {{-- ── Spent this month ───────────────────────────────────── --}}
            <section class="{{ $tile }} xl:flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-3 min-h-11">
                    <h2 class="{{ $h2 }}">{{ __('messages.spent_this_month') }}</h2>
                    <a href="{{ route('reports.index') }}" class="{{ $link }} !bg-white dark:!bg-slate-700 lg:!bg-gray-100">{{ __('messages.reports') }}<span class="material-icons-round text-lg" aria-hidden="true">chevron_right</span></a>
                </div>
                <x-big-amount :value="$stats['month_spent']" :currency="$currency" class="text-[2.5rem] lg:text-[3rem] leading-[1.15] text-gray-900 dark:text-white" />
                @php
                    $blocks = [
                        [__('messages.bills'), $stats['month_paid'], 'bg-slate-900 text-white dark:bg-white dark:text-slate-900', route('bills.index')],
                        [__('messages.expenses_menu'), $stats['month_purchases'], 'bg-amber-500 text-slate-900', route('expenses.index')],
                        [__('messages.vehicles'), $stats['month_vehicles'], 'bg-gray-200 dark:bg-slate-600 text-gray-900 dark:text-white', route('vehicles.index')],
                    ];
                    $top = max(array_column($blocks, 1)) ?: 1;
                @endphp
                <div class="grid grid-cols-3 gap-1.5 items-end pt-3 xl:flex-1">
                    @foreach($blocks as [$name, $sum, $tone, $to])
                        <a href="{{ $to }}" class="min-w-0 flex flex-col gap-2">
                            <span class="text-[0.8125rem] sm:text-[0.9375rem] font-medium tabular-nums text-gray-900 dark:text-white">{{ money($sum, $currency) }}</span>
                            <span class="rounded-[20px] px-3 pb-2 flex items-end text-[0.8125rem] sm:text-sm {{ $tone }}" style="height: {{ 40 + round(84 * $sum / $top) }}px"><span class="truncate">{{ $name }}</span></span>
                        </a>
                    @endforeach
                </div>
            </section>

            {{-- ── Income ─────────────────────────────────────────────── --}}
            <section class="{{ $tile }}">
                <div class="flex flex-wrap items-center justify-between gap-x-3 min-h-11">
                    <h2 class="{{ $h2 }}"><a href="{{ route('income.index') }}" class="inline-flex items-center min-h-11 -my-2 pr-3">{{ __('messages.hero_income') }}</a></h2>
                    <span class="text-sm lg:text-[0.9375rem] text-gray-500 dark:text-slate-400 tabular-nums">{{ __('messages.amount_of', ['amount' => num($stats['month_income_received']), 'total' => money($stats['month_income_expected'], $currency)]) }}</span>
                </div>
                @forelse($awaited as $income)
                    <x-income-row :income="$income" tile />
                @empty
                    <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 py-1.5">{{ __('messages.no_income_due') }}</p>
                @endforelse
            </section>
        </div>

        <div class="min-w-0 hidden lg:grid lg:col-span-2 lg:grid-cols-2 xl:col-span-1 xl:flex xl:flex-col gap-3">
            {{-- ── The month as an arc ────────────────────────────────── --}}
            @php
                $total = $stats['month_paid'] + $stats['month_outstanding'];
                $lateSum = min($stats['month_late'], $stats['month_outstanding']);
                $soon = max(0, $stats['month_outstanding'] - $lateSum);
                $arcs = []; $at = 0;
                foreach ([['paid', $stats['month_paid']], ['late', $lateSum], ['soon', $soon]] as [$key, $sum]) {
                    $part = $total > 0 ? $sum / $total * 100 : 0;
                    if ($part > 0) $arcs[] = [$key, $at, $part];
                    $at += $part;
                }
                $stroke = ['paid' => 'stroke-slate-900 dark:stroke-white', 'late' => 'stroke-red-600', 'soon' => 'stroke-amber-500'];
                $dot = ['paid' => 'bg-slate-900 dark:bg-white', 'late' => 'bg-red-600', 'soon' => 'bg-amber-500'];
            @endphp
            <section class="xl:flex-1 rounded-[30px] bg-white dark:bg-slate-800 px-6 py-5 flex flex-col justify-center gap-3.5">
                <a href="{{ route('dashboard.month') }}" class="relative block w-full max-w-[330px] mx-auto">
                    <svg viewBox="0 0 280 150" fill="none" stroke-width="16" stroke-linecap="round" class="block w-full" aria-hidden="true">
                        <path d="M16 140 A124 124 0 0 1 264 140" pathLength="100" class="stroke-gray-100 dark:stroke-slate-700"/>
                        @foreach($arcs as [$key, $from, $part])
                            <path d="M16 140 A124 124 0 0 1 264 140" pathLength="100" class="{{ $stroke[$key] }}" stroke-dasharray="{{ round(max(0.1, $part - ($loop->last ? 0 : 7.5)), 2) }} 200" stroke-dashoffset="{{ round(-$from, 2) }}"/>
                        @endforeach
                    </svg>
                    <span class="absolute inset-x-0 bottom-0 text-center">
                        <x-big-amount :value="$stats['month_outstanding']" :currency="$currency" class="text-[2.375rem] leading-[1.1] text-gray-900 dark:text-white" />
                        <span class="block text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.left_for_the_month') }}</span>
                    </span>
                </a>
                <div class="space-y-1.5 text-[0.9375rem]">
                    @foreach([['paid', __('messages.legend_paid'), $stats['month_paid']], ['late', __('messages.legend_late'), $lateSum], ['soon', __('messages.legend_soon'), $soon]] as [$key, $name, $sum])
                        <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full {{ $dot[$key] }}"></span><span class="flex-1 text-gray-500 dark:text-slate-400">{{ $name }}</span><span class="font-medium tabular-nums text-gray-900 dark:text-white">{{ money($sum, $currency) }}</span></div>
                    @endforeach
                </div>
            </section>

            {{-- ── The shopping list ──────────────────────────────────── --}}
            @if($list)
                @php $names = $list->items()->where('checked', false)->latest('id')->limit(6)->pluck('name'); @endphp
                <a href="{{ route('shopping-list.show', $list) }}" class="block rounded-[30px] bg-amber-500 text-slate-900 pl-[22px] pr-4 py-4">
                    <span class="flex items-center justify-between gap-3">
                        <span class="min-w-0"><span class="block text-[1.3125rem] font-medium tracking-[-0.03em] truncate">{{ $list->name }}</span><span class="block text-[0.9375rem]">{{ trans_choice('messages.to_buy_count', $list->pending_items_count, ['count' => $list->pending_items_count]) }}</span></span>
                        <span class="shrink-0 w-12 h-12 rounded-full bg-slate-900/10 flex items-center justify-center"><span class="material-icons-round" aria-hidden="true">chevron_right</span></span>
                    </span>
                    @if($names->isNotEmpty())<span class="block mt-3 pr-2 text-[0.9375rem] leading-normal line-clamp-3">{{ $names->join(', ') }}{{ $list->pending_items_count > 6 ? ' ' . __('messages.and_more', ['count' => $list->pending_items_count - 6]) : '' }}</span>@endif
                </a>
            @endif
        </div>
    </div>
@endsection
