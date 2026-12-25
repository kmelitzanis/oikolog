@extends('layouts.app')
@section('title', __('messages.wallets_and_income'))
@section('hero', '1')

{{-- Where the money is, and what comes into it, on one page. --}}
@section('content')
    @php
        $currency = auth()->user()->currency_code;
        $net = round($accountStats['in'] - $accountStats['out'], 2);
        $filtered = request()->hasAny(['search', 'frequency', 'status']);
        $card = 'min-w-0 lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:p-5';
        $h2 = 'text-xl lg:text-[1.3125rem] font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $plus = 'shrink-0 w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center';
        $figures = [
            [__('messages.in_this_month'), $accountStats['in'], '+'],
            [__('messages.out_this_month'), $accountStats['out'], '−'],
            [__('messages.net_month_short'), abs($net), $net < 0 ? '−' : '+'],
        ];
    @endphp

    <x-hero class="!pb-5">
        <h1 class="min-h-11 flex items-center text-[1.0625rem] font-medium">{{ __('messages.wallets_and_income') }}</h1>
        <div>
            <div class="text-[0.9375rem] text-slate-900/85">{{ __('messages.you_have_in_all') }}</div>
            <x-big-amount :value="$accountStats['total']" :currency="$currency" quiet="text-slate-900/70" class="block text-[2.875rem] leading-[1.14] !tracking-[-0.055em]" />
            @if($accountStats['budget_count'])<div class="text-sm text-slate-900/85 mt-1 tabular-nums">{{ __('messages.budget_left_line') }}: {{ money($accountStats['budget_left'], $currency) }}</div>@endif
        </div>
        <div class="grid grid-cols-3 gap-1.5">
            @foreach($figures as [$name, $sum, $sign])
                <div class="min-w-0 rounded-[20px] bg-slate-900/10 px-3 py-2.5"><div class="text-[0.8125rem] truncate">{{ $name }}</div><div class="text-[0.9375rem] font-medium tabular-nums whitespace-nowrap tracking-[-0.02em]">{{ $sign }}{{ money($sum, $currency, $sum >= 10000 ? 0 : 2) }}</div></div>
            @endforeach
        </div>
    </x-hero>

    <div class="hidden lg:flex flex-wrap items-end justify-between gap-3.5 mb-5">
        <h1 class="pl-2 text-[2.625rem] leading-[1.1] font-normal tracking-[-0.05em] text-gray-900 dark:text-white">{{ __('messages.wallets_and_income') }}</h1>
        <div class="flex gap-2">
            <x-btn variant="outline" :href="route('accounts.create')" icon="account_balance_wallet">{{ __('messages.add_account') }}</x-btn>
            <x-btn :href="route('income.create')" icon="add">{{ __('messages.add_income') }}</x-btn>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-3 mt-3 lg:mt-0 items-start">
        <div class="min-w-0 space-y-3">
            <section class="hidden lg:block rounded-[30px] bg-amber-500 text-slate-900 p-5">
                <div class="text-[0.9375rem]">{{ __('messages.you_have_in_all') }}</div>
                <x-big-amount :value="$accountStats['total']" :currency="$currency" quiet="text-slate-900/70" class="block text-[3rem] leading-[1.15]" />
                @if($accountStats['budget_count'])<div class="text-[0.9375rem] tabular-nums">{{ __('messages.budget_left_line') }}: {{ money($accountStats['budget_left'], $currency) }}</div>@endif
                <div class="grid grid-cols-3 gap-2 mt-4">
                    @foreach($figures as [$name, $sum, $sign])
                        <div class="min-w-0 rounded-[20px] bg-slate-900/10 px-4 py-3"><div class="text-sm truncate">{{ $name }}</div><div class="text-lg font-medium tabular-nums whitespace-nowrap">{{ $sign }}{{ money($sum, $currency) }}</div></div>
                    @endforeach
                </div>
            </section>
            <section class="{{ $card }}">
                <div class="flex items-center justify-between min-h-11 mb-1"><h2 class="{{ $h2 }}">{{ __('messages.accounts') }}</h2><a href="{{ route('accounts.create') }}" aria-label="{{ __('messages.add_account') }}" title="{{ __('messages.add_account') }}" class="{{ $plus }}"><span class="material-icons-round" aria-hidden="true">add</span></a></div>
                @include('accounts._list', ['rows' => $accountRows])
            </section>
        </div>

        <section class="{{ $card }}" x-data>
            <div class="flex items-center gap-2 min-h-11 mb-1">
                <div class="flex-1 min-w-0"><h2 class="{{ $h2 }}">{{ __('messages.hero_income') }}</h2></div>
                <button type="button" @click="$dispatch('open-sheet', 'income-filters')" aria-label="{{ __('messages.filters') }}" class="{{ $plus }} relative"><span class="material-icons-round text-xl" aria-hidden="true">tune</span>@if($filtered)<span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-amber-500"></span>@endif</button>
                <a href="{{ route('income.create') }}" aria-label="{{ __('messages.add_income') }}" title="{{ __('messages.add_income') }}" class="{{ $plus }}"><span class="material-icons-round" aria-hidden="true">add</span></a>
            </div>
            <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 mb-1 tabular-nums">{{ __('messages.came_in_of', ['amount' => num($stats['received_this_month']), 'total' => money($stats['monthly_income'], $currency)]) }}</p>
            @if($filtered)<a href="{{ route('income.index') }}" class="inline-flex my-1 h-9 px-3.5 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 text-sm font-medium items-center gap-1">{{ __('messages.clear_filters') }}<span class="material-icons-round !text-[18px]" aria-hidden="true">close</span></a>@endif

            @forelse($incomes as $income)
                @php
                    $daysUntil = $income->daysUntilNext();
                    $isOnce    = $income->frequency === 'once';
                    $received  = $isOnce ? ! $income->canReceiveNow() && $income->last_received_date : $income->isReceivedThisCycle();
                    $isLate    = ! $isOnce && $income->is_active && $income->daysLate() > 0;
                    $delay     = $income->lastReceiptDelay();
                    $tone = 'text-gray-500 dark:text-slate-400';
                    $note = match (true) {
                        ! $income->is_active => __('messages.inactive'),
                        $isLate => trans_choice('messages.income_late_by', $income->daysLate(), ['days' => $income->daysLate()]),
                        (bool) $received => __('messages.income_received_badge') . match (true) {
                            $delay === null => '',
                            $delay > 0 => ', ' . trans_choice('messages.income_came_late', $delay, ['days' => $delay]),
                            $delay < 0 => ', ' . trans_choice('messages.income_came_early', -$delay, ['days' => -$delay]),
                            default => ', ' . __('messages.income_came_on_time'),
                        },
                        $isOnce => $income->start_date?->translatedFormat('j M Y') ?? '',
                        $daysUntil === 0 => __('messages.expected_today'),
                        $daysUntil !== null => __('messages.in_days', ['days' => $daysUntil]),
                        default => '',
                    };
                    if ($income->is_active) $tone = $isLate ? 'text-red-700 dark:text-red-300' : ($received ? 'text-emerald-700 dark:text-emerald-400' : $tone);
                @endphp
                <div class="flex items-center gap-3 min-h-[62px] {{ $income->is_active ? '' : 'opacity-60' }}">
                    <a href="{{ route('income.show', $income) }}" class="flex-1 min-w-0 flex items-center gap-3 self-stretch">
                        <span class="shrink-0 w-[42px] h-[42px] rounded-full flex items-center justify-center {{ $isLate ? 'bg-red-50 dark:bg-red-900/40 text-red-700 dark:text-red-300' : 'bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200' }}" aria-hidden="true"><span class="material-icons-round text-[20px]">savings</span></span>
                        <span class="flex-1 min-w-0">
                            <span class="flex items-baseline justify-between gap-3 text-base tracking-[-0.015em]"><span class="font-medium text-gray-900 dark:text-white truncate">{{ $income->name }}</span><span class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">{{ money($income->amount, $income->currency_code) }}</span></span>
                            <span class="block text-sm truncate {{ $tone }}">{{ $note }}@if($income->account)<span class="text-gray-500 dark:text-slate-400"> · {{ $income->account->name }}</span>@endif</span>
                        </span>
                    </a>
                    {{-- Only once the money is due (or a few days before): a tap any
                         earlier would deposit the same salary twice. --}}
                    @if($income->canReceiveNow())
                        <form method="POST" action="{{ route('income.receive', $income) }}" data-inplace class="shrink-0">
                            @csrf
                            <button type="submit" aria-label="{{ __('messages.received_named', ['name' => $income->name]) }}" class="h-11 flex items-center"><span class="h-9 px-3.5 rounded-full text-sm font-medium flex items-center {{ $isLate ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-gray-100 text-gray-900 dark:bg-slate-700 dark:text-white' }}">{{ __('messages.fab_income_received') }}</span></button>
                        </form>
                    @endif
                </div>
            @empty
                <x-empty-state quiet icon="savings" :title="__('messages.no_incomes')">
                    @unless($filtered)<x-btn :href="route('income.create')" icon="add">{{ __('messages.add_first_income') }}</x-btn>@endunless
                </x-empty-state>
            @endforelse
            @if($incomes->hasPages())<div class="mt-3">{{ $incomes->appends(request()->query())->links() }}</div>@endif
        </section>
    </div>

    <x-sheet name="income-filters" :title="__('messages.filters')">
        <form method="GET" action="{{ route('income.index') }}" class="space-y-3.5">
            <x-rows>
                <x-row :label="__('messages.search')"><x-pick as="input" name="search" value="{{ request('search') }}" placeholder="{{ __('messages.name') }}" /></x-row>
                <x-row :label="__('messages.how_often')"><x-pick name="frequency"><option value="">{{ __('messages.all_frequencies') }}</option>@foreach(['once','weekly','biweekly','monthly','quarterly','yearly'] as $f)<option value="{{ $f }}" @selected(request('frequency') === $f)>{{ __('messages.freq_' . $f) }}</option>@endforeach</x-pick></x-row>
                <x-row :label="__('messages.status')"><x-pick name="status"><option value="">{{ __('messages.all_status') }}</option><option value="active" @selected(request('status') === 'active')>{{ __('messages.filter_active') }}</option><option value="inactive" @selected(request('status') === 'inactive')>{{ __('messages.inactive') }}</option></x-pick></x-row>
            </x-rows>
            <x-btn type="submit" size="lg" block>{{ __('messages.show') }}</x-btn>
        </form>
    </x-sheet>
@endsection
