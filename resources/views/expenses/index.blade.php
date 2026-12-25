@extends('layouts.app')
@section('title', __('messages.expenses_menu'))
@section('hero', '1')

{{--
    Everyday purchases, a month at a time: how much, next to the three months
    before, then on what, then the purchases by day. A row opens its purchase;
    changing and deleting live there.
--}}
@section('content')
    @php
        $currency = auth()->user()->currency_code;
        $top = max(1, max(array_column($months, 'total')));
        $name = fn ($m) => \Illuminate\Support\Str::ucfirst($m->translatedFormat($m->isSameYear(now()) ? 'F' : 'F Y'));
        $url = fn ($m) => route('expenses.index', ['month' => $m->format('Y-m')]);
        $before = $months[count($months) - 2]['total'];
        $diff = round($total - $before, 2);
        $circle = 'shrink-0 w-11 h-11 rounded-full flex items-center justify-center';
    @endphp

    <div x-data="{ category: '' }">
        <x-hero class="!pb-5">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ $url($month->copy()->subMonth()) }}" aria-label="{{ __('messages.previous_month') }}" class="{{ $circle }} bg-slate-900/10 border border-slate-900/10"><span class="material-icons-round" aria-hidden="true">chevron_left</span></a>
                <h1 class="text-[1.0625rem] font-medium">{{ __('messages.expenses_menu') }}</h1>
                @if($isCurrent)<span class="w-11"></span>@else<a href="{{ $url($month->copy()->addMonth()) }}" aria-label="{{ __('messages.next_month') }}" class="{{ $circle }} bg-slate-900/10 border border-slate-900/10"><span class="material-icons-round" aria-hidden="true">chevron_right</span></a>@endif
            </div>
            <div>
                <div class="text-[0.9375rem] text-slate-900/85">{{ $name($month) }}</div>
                <x-big-amount :value="$total" :currency="$currency" quiet="text-slate-900/70" class="block text-[2.875rem] leading-[1.14] !tracking-[-0.055em]" />
            </div>
            @include('expenses._beams', ['light' => true])
        </x-hero>

        <div class="hidden lg:flex flex-wrap items-end justify-between gap-3.5 mb-5">
            <div class="pl-2">
                <h1 class="text-[2.625rem] leading-[1.1] font-normal tracking-[-0.05em] text-gray-900 dark:text-white">{{ __('messages.expenses_menu') }}</h1>
                <p class="mt-1 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.expenses_subtitle') }}</p>
            </div>
            <div class="flex items-center gap-2" x-data>
                <div class="flex items-center p-0.5 rounded-full bg-white dark:bg-slate-800">
                    <a href="{{ $url($month->copy()->subMonth()) }}" aria-label="{{ __('messages.previous_month') }}" class="{{ $circle }} hover:bg-gray-100 dark:hover:bg-slate-700"><span class="material-icons-round" aria-hidden="true">chevron_left</span></a>
                    <span class="min-w-32 text-center text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ $name($month) }}</span>
                    @if($isCurrent)<span class="w-11"></span>@else<a href="{{ $url($month->copy()->addMonth()) }}" aria-label="{{ __('messages.next_month') }}" class="{{ $circle }} hover:bg-gray-100 dark:hover:bg-slate-700"><span class="material-icons-round" aria-hidden="true">chevron_right</span></a>@endif
                </div>
                <x-btn type="button" icon="add" class="!min-h-12" @click="$dispatch('open-sheet', 'purchase')">{{ __('messages.expense_add') }}</x-btn>
            </div>
        </div>

        <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 mt-3 lg:mt-0 items-start">
            <div class="min-w-0 space-y-3 lg:sticky lg:top-4">
                <section class="hidden lg:block rounded-[30px] bg-white dark:bg-slate-800 p-5">
                    <x-big-amount :value="$total" :currency="$currency" class="block text-[3rem] leading-[1.15] text-gray-900 dark:text-white" />
                    <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 mb-4">{{ trans_choice('messages.expenses_count', $expenses->count(), ['count' => $expenses->count()]) }}@if($before > 0 && ! $isCurrent) · {{ __($diff >= 0 ? 'messages.more_than' : 'messages.less_than', ['amount' => money(abs($diff), $currency), 'month' => $name($month->copy()->subMonth())]) }}@endif</p>
                    @include('expenses._beams', ['light' => false])
                </section>

                @if($byCategory->isNotEmpty())
                    <section class="lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:p-5">
                        <div class="flex items-center justify-between min-h-11">
                            <h2 class="text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white">{{ __('messages.by_category') }}</h2>
                            <button type="button" x-show="category" x-cloak @click="category = ''" class="h-11 px-4 rounded-full bg-gray-100 dark:bg-slate-700 text-sm font-medium text-gray-900 dark:text-white">{{ __('messages.show_all') }}</button>
                        </div>
                        @foreach($byCategory as $category => $row)
                            <button type="button" @click="category = category === '{{ $category }}' ? '' : '{{ $category }}'" :aria-pressed="category === '{{ $category }}'"
                                    class="w-full flex items-center gap-3 min-h-14 text-left transition-opacity" :class="category && category !== '{{ $category }}' && 'opacity-45'">
                                <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ \App\Models\Expense::CATEGORIES[$category] ?? 'more_horiz' }}</span></span>
                                <span class="flex-1 min-w-0">
                                    <span class="flex justify-between gap-3 text-base tracking-[-0.015em]"><span class="font-medium truncate text-gray-900 dark:text-white">{{ __('messages.expense_category_' . $category) }} <span class="text-sm font-normal text-gray-500 dark:text-slate-400">{{ $row['count'] }}</span></span><span class="font-medium tabular-nums text-gray-900 dark:text-white">{{ money($row['amount'], $currency) }}</span></span>
                                    <span class="block mt-1.5 h-1.5 rounded-full bg-gray-100 dark:bg-slate-700 overflow-hidden"><span class="block h-full rounded-full bg-amber-500" style="width: {{ $total > 0 ? max(2, round($row['amount'] / $total * 100)) : 0 }}%"></span></span>
                                </span>
                            </button>
                        @endforeach
                    </section>
                @endif
            </div>

            <section class="min-w-0 lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:p-5">
                @forelse($days as $day => $items)
                    <div x-show="! category || @js($items->pluck('category')->unique()->values()).includes(category)">
                        <div class="flex items-center justify-between min-h-10 text-sm text-gray-500 dark:text-slate-400 {{ $loop->first ? '' : 'mt-2' }}">
                            <h2>{{ \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($day)->translatedFormat('l j F')) }}</h2>
                            <span x-show="! category" class="tabular-nums">{{ money($items->sum('amount'), $currency) }}</span>
                        </div>
                        @foreach($items as $expense)
                            <a href="{{ route('expenses.edit', $expense) }}" x-show="! category || category === '{{ $expense->category }}'" class="flex items-center gap-3 min-h-14 rounded-2xl lg:-mx-2 lg:px-2 lg:hover:bg-gray-50 lg:dark:hover:bg-slate-700/50">
                                <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $expense->icon() }}</span></span>
                                <span class="flex-1 min-w-0">
                                    <span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $expense->name }}</span>
                                    <span class="block text-sm text-gray-500 dark:text-slate-400 truncate">{{ __('messages.expense_category_' . $expense->category) }}@if($expense->account) · {{ $expense->account->name }}@endif @if($expense->is_shared && $expense->created_by !== auth()->id()) · {{ $expense->creator?->name }}@endif</span>
                                </span>
                                <span class="shrink-0 text-base font-medium tabular-nums text-gray-900 dark:text-white">{{ money($expense->amount, $expense->currency_code) }}</span>
                            </a>
                        @endforeach
                    </div>
                @empty
                    <x-empty-state icon="shopping_bag" :title="__('messages.expenses_none')" :text="__('messages.expenses_none_hint')">
                        <x-btn type="button" icon="add" @click="$dispatch('open-sheet', 'purchase')">{{ __('messages.expense_add') }}</x-btn>
                    </x-empty-state>
                @endforelse
            </section>
        </div>
    </div>
@endsection
