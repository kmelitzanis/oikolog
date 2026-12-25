@extends('layouts.app')
@section('title', __('messages.month_overview'))

{{-- The month as a line: how far the bills are, and how far the days are. --}}
@section('content')
    @php
        $currency = auth()->user()->currency_code;
        $allClear = $attention->isEmpty();
    @endphp

    <div class="max-w-[560px] mx-auto space-y-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" aria-label="{{ __('messages.back') }}" class="w-11 h-11 rounded-full shrink-0 flex items-center justify-center bg-white dark:bg-slate-800 text-gray-900 dark:text-white"><span class="material-icons-round" aria-hidden="true">arrow_back</span></a>
            <div class="min-w-0">
                <h1 class="text-[1.5rem] leading-tight font-medium tracking-[-0.035em] text-gray-900 dark:text-white">{{ $allClear ? __('messages.clear_until_next') : __('messages.needs_attention') }}</h1>
                <p class="text-sm text-gray-500 dark:text-slate-400">{{ __('messages.day_x_of_y', ['day' => $month['day'], 'days' => $month['days']]) }}</p>
            </div>
        </div>

        <section class="rounded-[30px] bg-amber-500 text-slate-900 px-5 pt-5 pb-4">
            <div class="text-[0.9375rem]">{{ __('messages.left_to_pay_label') }}</div>
            <x-big-amount :value="$month['outstanding']" :currency="$currency" quiet="text-slate-900/70" class="block text-[2.875rem] leading-[1.15]" />
            <div class="flex justify-between gap-3 text-sm mt-3 tabular-nums"><span>{{ __('messages.pct_done', ['pct' => $month['pct']]) }}</span><span>{{ __('messages.of_amount', ['amount' => money($month['load'], $currency)]) }}</span></div>
            <div class="relative mt-2.5 h-3.5 rounded-full bg-slate-900/15">
                <div class="h-full rounded-full bg-slate-900" style="width: {{ $month['pct'] }}%"></div>
                <span class="absolute -top-1 -bottom-1 w-1 rounded-full bg-white ring-1 ring-slate-900/40" style="left: calc({{ $month['day_pct'] }}% - 2px)" title="{{ __('messages.today') }}"></span>
            </div>
            <div class="flex justify-between text-[0.8125rem] mt-2"><span>{{ now()->startOfMonth()->translatedFormat('j M') }}</span><span>{{ now()->endOfMonth()->translatedFormat('j M') }}</span></div>
        </section>

        @if($allClear)
            <section class="rounded-[30px] bg-white dark:bg-slate-800 p-5 flex items-center gap-3">
                <span class="w-[42px] h-[42px] shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center"><span class="material-icons-round" aria-hidden="true">check</span></span>
                <span><span class="block text-base font-medium text-gray-900 dark:text-white">{{ __('messages.month_closed_clear') }}</span><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.nothing_overdue') }}</span></span>
            </section>
        @else
            <section class="rounded-[30px] bg-white dark:bg-slate-800 px-5 py-4">
                @foreach($attention as $bill)<x-bill-row :bill="$bill" />@endforeach
            </section>
        @endif

        <section class="rounded-[30px] bg-white dark:bg-slate-800 px-5 py-4">
            <h2 class="text-lg font-medium tracking-[-0.025em] text-gray-900 dark:text-white mb-1">{{ __('messages.then_nothing_until') }}</h2>
            @forelse($later as $bill)
                <a href="{{ route('bills.show', $bill) }}" class="flex items-center gap-3 min-h-12 text-[0.9375rem]">
                    <span class="w-16 shrink-0 text-gray-500 dark:text-slate-400">{{ $bill->next_due_date->translatedFormat('j M') }}</span>
                    <span class="flex-1 min-w-0 font-medium text-gray-900 dark:text-white truncate">{{ $bill->name }}</span>
                    <span class="shrink-0 tabular-nums text-gray-900 dark:text-white">{{ money($bill->amountDueNow(), $currency) }}</span>
                </a>
            @empty
                <p class="py-3 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.nothing_later') }}</p>
            @endforelse
        </section>
    </div>
@endsection
