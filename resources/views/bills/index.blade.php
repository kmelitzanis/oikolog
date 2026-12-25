@extends('layouts.app')
@section('title', __('messages.bills'))
@section('hero', '1')

{{--
    Bills, list first: what is late, what is due by the month's end, and the
    rest folded with its total. The calendar is the other half of a switch.
--}}
@section('content')
    @php
        $currency = auth()->user()->currency_code;
        $left = ($groups['late']['sum'] ?? 0) + ($groups['month']['sum'] ?? 0);
        $monthEnd = now()->endOfMonth();
        $titles = [
            'late'  => __('messages.legend_late'),
            'month' => __('messages.until_date', ['date' => $monthEnd->translatedFormat('j F')]),
            'paid'  => __('messages.group_paid_now'),
            'later' => __('messages.group_later'),
            'done'  => __('messages.group_done'),
        ];
        $filtered = request()->hasAny(['search', 'category_id', 'frequency']) || $status !== 'all';
        $filters = array_filter([request('category_id'), request('frequency'), $status !== 'all' ? $status : null]);
        $seg = 'h-11 px-[18px] rounded-full text-[0.9375rem] font-medium flex items-center justify-center gap-1.5 transition';
        $circle = 'shrink-0 w-12 h-12 rounded-full flex items-center justify-center';
    @endphp

    <div x-data="billsPageCal()" x-init="init()" data-search="{{ request('search') }}">
        {{-- ── Phone: the amber top ───────────────────────────────────── --}}
        <x-hero>
            <div class="grid grid-cols-2 p-[3px] rounded-full bg-slate-900/10" role="group" aria-label="{{ __('messages.view') }}">
                <button type="button" @click="calOpen = false" :aria-pressed="! calOpen" class="{{ $seg }}" :class="calOpen || 'bg-white/50'"><span class="material-icons-round text-[19px]" aria-hidden="true">format_list_bulleted</span>{{ __('messages.view_list') }}</button>
                <button type="button" @click="showCalendar()" :aria-pressed="calOpen" class="{{ $seg }}" :class="calOpen && 'bg-white/50'"><span class="material-icons-round text-[19px]" aria-hidden="true">calendar_month</span>{{ __('messages.calendar') }}</button>
            </div>
            <div class="flex items-end justify-between gap-3">
                <div class="min-w-0"><h1 class="text-[0.9375rem] text-slate-900/85">{{ __('messages.bills_left') }}</h1>
                    <x-big-amount :value="$left" :currency="$currency" quiet="text-slate-900/70" class="block text-[2.875rem] leading-[1.14] !tracking-[-0.055em]" /></div>
                <div class="flex gap-1.5">
                    <button type="button" @click="$dispatch('open-sheet', 'bill-filters')" aria-label="{{ __('messages.filters') }}" class="{{ $circle }} bg-slate-900/10 border border-slate-900/10 relative"><span class="material-icons-round text-[22px]" aria-hidden="true">tune</span>@if($filters)<span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-slate-900"></span>@endif</button>
                    <button type="button" @click="find = ! find; calOpen = false; if (find) $nextTick(() => $refs.find.focus()); else q = ''" :aria-expanded="find" aria-label="{{ __('messages.search') }}" class="{{ $circle }} bg-slate-900/10 border border-slate-900/10"><span class="material-icons-round text-[22px]" aria-hidden="true" x-text="find ? 'close' : 'search'">search</span></button>
                </div>
            </div>
            <label x-show="find" x-cloak class="flex items-center gap-2.5 h-12 px-[18px] rounded-full bg-white">
                <span class="material-icons-round text-[19px]" aria-hidden="true">search</span>
                <input x-ref="find" type="search" x-model="q" aria-label="{{ __('messages.search_bill') }}" placeholder="{{ __('messages.search_bill_ph') }}" class="flex-1 min-w-0 bg-transparent border-0 outline-none text-base text-slate-900 placeholder:text-gray-500">
            </label>
        </x-hero>

        {{-- ── Computer: heading, search, switch ──────────────────────── --}}
        <div class="hidden lg:flex flex-wrap items-end justify-between gap-3.5 mb-5">
            <div class="pl-2">
                <h1 class="text-[2.625rem] leading-[1.1] font-normal tracking-[-0.05em] text-gray-900 dark:text-white">{{ __('messages.bills') }}</h1>
                <p class="mt-1 text-[0.9375rem] text-gray-500 dark:text-slate-400 tabular-nums">{!! __('messages.bills_left_line', ['amount' => '<span class="font-medium text-gray-900 dark:text-white">' . e(money($left, $currency)) . '</span>']) !!}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <label class="flex items-center gap-2.5 w-60 h-12 pl-4 pr-5 rounded-full bg-white dark:bg-slate-800 text-gray-500 dark:text-slate-400 focus-within:ring-2 focus-within:ring-amber-500">
                    <span class="material-icons-round text-xl" aria-hidden="true">search</span>
                    <input type="search" x-model="q" @input="calOpen = false" aria-label="{{ __('messages.search_bill') }}" placeholder="{{ __('messages.search_bill_ph') }}" class="flex-1 min-w-0 bg-transparent border-0 outline-none text-[0.9375rem] text-gray-900 dark:text-white">
                </label>
                <button type="button" @click="$dispatch('open-sheet', 'bill-filters')" class="h-12 px-[18px] rounded-full bg-white dark:bg-slate-800 text-[0.9375rem] font-medium text-gray-900 dark:text-white flex items-center gap-2"><span class="material-icons-round text-xl" aria-hidden="true">tune</span>{{ __('messages.filters') }}@if($filters) · {{ count($filters) }}@endif</button>
                <div class="flex p-0.5 rounded-full bg-white dark:bg-slate-800" role="group" aria-label="{{ __('messages.view') }}">
                    <button type="button" @click="calOpen = false" :aria-pressed="! calOpen" class="{{ $seg }}" :class="calOpen ? 'text-gray-900 dark:text-white' : 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'"><span class="material-icons-round text-[19px]" aria-hidden="true">format_list_bulleted</span>{{ __('messages.view_list') }}</button>
                    <button type="button" @click="showCalendar()" :aria-pressed="calOpen" class="{{ $seg }}" :class="calOpen ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-gray-900 dark:text-white'"><span class="material-icons-round text-[19px]" aria-hidden="true">calendar_month</span>{{ __('messages.calendar') }}</button>
                </div>
                <x-btn type="button" icon="add" class="!min-h-12" @click="$dispatch('open-sheet', 'new-bill')">{{ __('messages.add_bill') }}</x-btn>
            </div>
        </div>

        @if($filters || request('search'))
            <div class="flex flex-wrap items-center gap-2 my-3 lg:mt-0 text-[0.9375rem] text-gray-600 dark:text-slate-300">
                <span>{{ __('messages.showing_some', ['count' => $bills->count(), 'total' => $billCounts['all']]) }}</span>
                <a href="{{ route('bills.index') }}" class="h-9 px-3.5 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 text-sm font-medium flex items-center gap-1">{{ __('messages.clear_filters') }}<span class="material-icons-round !text-[18px]" aria-hidden="true">close</span></a>
            </div>
        @endif

        {{-- ── List ───────────────────────────────────────────────────── --}}
        <div x-show="! calOpen" class="mt-2 lg:mt-0 space-y-1.5 lg:space-y-3">
            @forelse($groups as $key => $group)
                <section x-data="{ open: {{ ! $group['folded'] || $filtered || count($groups) === 1 ? 'true' : 'false' }} }"
                         x-show="! q || [...$el.querySelectorAll('[data-name]')].some(r => hit(r))"
                         class="lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:px-[22px] {{ $group['folded'] ? 'lg:py-1' : 'lg:pt-3.5 lg:pb-2' }}">
                    @if($group['folded'])
                        <button type="button" @click="open = ! open" :aria-expanded="open || !! q"
                                class="w-full h-[50px] pl-[18px] pr-3 lg:px-0 rounded-full lg:rounded-none bg-gray-100 dark:bg-slate-800 lg:bg-transparent flex items-center gap-2 text-left">
                            <span class="flex-1 min-w-0 truncate text-[0.9375rem] lg:text-base font-medium text-gray-900 dark:text-white">{{ $titles[$key] }} <span class="font-normal text-gray-500 dark:text-slate-400">{{ $group['bills']->count() }}</span></span>
                            @if($group['sum'] > 0)<span class="text-[0.9375rem] lg:text-base text-gray-600 dark:text-slate-300 tabular-nums">{{ money($group['sum'], $currency) }}</span>@endif
                            <span class="material-icons-round text-xl text-gray-500 dark:text-slate-400 transition-transform" :class="(open || q) && 'rotate-180'" aria-hidden="true">expand_more</span>
                        </button>
                    @else
                        <div class="flex items-center justify-between gap-3 min-h-[42px]">
                            <h2 class="text-[1.1875rem] lg:text-[1.3125rem] font-medium tracking-[-0.03em] {{ $key === 'late' ? 'text-red-700 dark:text-red-300' : 'text-gray-900 dark:text-white' }}">{{ $titles[$key] }}</h2>
                            <span class="text-[0.9375rem] lg:text-base text-gray-500 dark:text-slate-400 tabular-nums">{{ money($group['sum'], $currency) }}</span>
                        </div>
                    @endif

                    <div x-show="open || q" @if($group['folded'] && ! $filtered && count($groups) > 1) x-cloak @endif>
                        {{-- Phone --}}
                        <div class="lg:hidden {{ $group['folded'] ? 'py-1' : '' }}">
                            @foreach($group['bills'] as $bill)<x-bill-row :bill="$bill" x-show="hit($el)" />@endforeach
                        </div>
                        {{-- Computer --}}
                        <table class="hidden lg:table w-full border-separate border-spacing-0 table-fixed" aria-label="{{ $titles[$key] }}">
                            <thead><tr class="text-[0.8125rem] text-gray-500 dark:text-slate-400 text-left">
                                <th scope="col" class="font-normal pb-1.5 w-[36%]">{{ __('messages.reports_bill') }}</th>
                                <th scope="col" class="font-normal pb-1.5 w-[15%]">{{ $key === 'paid' || $key === 'done' ? __('messages.paid') : __('messages.due_label') }}</th>
                                <th scope="col" class="font-normal pb-1.5 w-[17%]">{{ __('messages.how_often') }}</th>
                                <th scope="col" class="font-normal pb-1.5 w-[15%] text-right">{{ __('messages.amount') }}</th>
                                <th scope="col" class="font-normal pb-1.5 w-[17%]"><span class="sr-only">{{ __('messages.actions') }}</span></th>
                            </tr></thead>
                            <tbody>
                                @foreach($group['bills'] as $bill)
                                    @php $isLate = $bill->status() === 'overdue'; $isPaid = $bill->isCurrentCyclePaid(); @endphp
                                    <tr data-name="{{ mb_strtolower($bill->name . ' ' . $bill->provider?->name . ' ' . $bill->category?->name) }}" x-show="hit($el)" class="[&>*]:border-t [&>*]:border-gray-100 dark:[&>*]:border-slate-700 [&>*]:h-[60px] text-[0.9375rem]">
                                        <th scope="row" class="text-left font-medium pr-3">
                                            <a href="{{ route('bills.show', $bill) }}" class="flex items-center gap-3.5 min-w-0 text-base tracking-[-0.015em] text-gray-900 dark:text-white hover:underline underline-offset-4 decoration-gray-300">
                                                <x-bill-icon :bill="$bill" :late="$isLate" />
                                                <span class="min-w-0"><span class="block truncate">{{ $bill->name }}</span>@if($bill->provider || $bill->category)<span class="block truncate text-[0.8125rem] font-normal tracking-normal text-gray-500 dark:text-slate-400">{{ $bill->provider?->name ?? $bill->category?->name }}</span>@endif</span></a></th>
                                        <td class="truncate"><x-bill-due :bill="$bill" /></td>
                                        <td class="truncate text-gray-500 dark:text-slate-400">{{ __('messages.freq_' . $bill->frequency) }}</td>
                                        <td class="text-right tabular-nums">
                                            @if($bill->cost_varies && ! $isPaid)
                                                <x-editable-amount :bill="$bill" />
                                            @else
                                                <span class="text-base font-medium text-gray-900 dark:text-white">{{ money($isPaid ? ($bill->latestPayment?->amount ?? $bill->amount) : $bill->amountDueNow(), $bill->currency_code) }}</span>
                                            @endif
                                            @if($bill->status() === 'partial')<span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.of_amount', ['amount' => money($bill->periodAmount(), $bill->currency_code)]) }}</span>
                                            @elseif($bill->tracksDebt())<span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.debt_left', ['amount' => money($bill->debt_remaining, $bill->currency_code)]) }}</span>@endif
                                        </td>
                                        <td><span class="flex items-center justify-end gap-0.5 pl-3">
                                            @if($isPaid)<span class="flex items-center gap-1 text-sm font-medium text-emerald-700 dark:text-emerald-400 pr-1"><span class="material-icons-round text-lg" aria-hidden="true">check</span>{{ __('messages.paid') }}</span>
                                            @elseif($bill->is_active)<x-pay-button :bill="$bill" />@endif
                                            <a href="{{ route('bills.edit', $bill) }}" aria-label="{{ __('messages.edit') }}: {{ $bill->name }}" title="{{ __('messages.edit') }}" class="shrink-0 w-11 h-11 rounded-full flex items-center justify-center text-gray-500 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-700"><span class="material-icons-round text-xl" aria-hidden="true">edit</span></a>
                                        </span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @empty
                <div class="mt-3 rounded-[30px] bg-gray-100 dark:bg-slate-800 lg:bg-white lg:dark:bg-slate-800">
                    @if($filtered)
                        <x-empty-state quiet icon="filter_alt_off" :title="__('messages.no_bills')" :text="__('messages.try_adjusting_filters')">
                            <x-btn variant="dark" :href="route('bills.index')">{{ __('messages.clear_filters') }}</x-btn></x-empty-state>
                    @else
                        <x-empty-state icon="receipt_long" :title="__('messages.no_bills')" :text="__('messages.no_bills_hint')">
                            <x-btn :href="route('bills.create')" icon="add">{{ __('messages.add_bill') }}</x-btn></x-empty-state>
                    @endif
                </div>
            @endforelse
            <p x-show="q && ! [...$root.querySelectorAll('[data-name]')].some(r => hit(r))" x-cloak class="py-6 text-center text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_results') }}</p>
        </div>

        {{-- ── Calendar ───────────────────────────────────────────────── --}}
        <div x-show="calOpen" x-cloak class="mt-3 lg:mt-0 grid lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] gap-3 items-start">
            <section class="lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:p-5">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <button type="button" @click="prevMonth()" aria-label="{{ __('messages.previous_month') }}" class="w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center"><span class="material-icons-round" aria-hidden="true">chevron_left</span></button>
                    <button type="button" @click="goToday()" class="min-h-11 px-3 text-lg font-medium tracking-[-0.025em] text-gray-900 dark:text-white"><span x-text="monthName"></span> <span class="font-normal text-gray-500 dark:text-slate-400" x-text="year"></span></button>
                    <button type="button" @click="nextMonth()" aria-label="{{ __('messages.next_month') }}" class="w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center"><span class="material-icons-round" aria-hidden="true">chevron_right</span></button>
                </div>
                <div class="grid grid-cols-7 gap-1 lg:gap-1.5 text-center">
                    {{-- Keyed by index: the short names repeat letters. --}}
                    <template x-for="(d, i) in weekdayNames" :key="i"><span class="py-1 text-[0.8125rem] text-gray-500 dark:text-slate-400" x-text="d"></span></template>
                    <template x-for="cell in calendarCells" :key="cell.date">
                        <button type="button" @click="day = cell.date" :disabled="! cell.events.length" :aria-pressed="day === cell.date" :aria-label="dayLabel(cell)"
                                class="h-[50px] lg:h-[74px] min-w-0 rounded-2xl flex flex-col items-center justify-center border-[1.5px] transition"
                                :class="[day === cell.date && cell.events.length ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : (cell.events.length ? 'bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white' : 'text-gray-700 dark:text-slate-300'), cell.isToday ? 'border-amber-500' : 'border-transparent', cell.currentMonth ? '' : 'opacity-40']">
                            <span class="text-[0.9375rem]" :class="cell.events.length && 'font-medium'" x-text="cell.day"></span>
                            <span x-show="cell.events.length" class="text-xs lg:text-[0.8125rem] font-medium tabular-nums" :class="day === cell.date ? '' : cell.tone" x-text="cell.total"></span>
                        </button>
                    </template>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 mt-3 text-[0.8125rem] font-medium"><span class="text-red-700 dark:text-red-300">{{ __('messages.legend_expired') }}</span><span class="text-amber-800 dark:text-amber-400">{{ __('messages.legend_soon') }}</span><span class="text-emerald-700 dark:text-emerald-400">{{ __('messages.legend_paid_or_income') }}</span></div>
            </section>
            <section class="lg:rounded-[30px] lg:bg-white lg:dark:bg-slate-800 lg:p-5" aria-live="polite">
                <h2 class="text-[1.0625rem] lg:text-[1.3125rem] font-medium tracking-[-0.025em] text-gray-900 dark:text-white min-h-10 flex items-center" x-text="dayTitle"></h2>
                <template x-for="ev in dayEvents" :key="ev.id">
                    <a :href="ev.url" class="flex items-center gap-3 min-h-14">
                        <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center"><span class="material-icons-round text-[20px]" aria-hidden="true" x-text="ev.extendedProps.type === 'income' ? 'savings' : (ev.extendedProps.icon || 'receipt')"></span></span>
                        <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate" x-text="eventTitle(ev)"></span><span class="block text-sm" :class="toneOf(ev)" x-text="stateOf(ev)"></span></span>
                        <span class="text-base font-medium tabular-nums text-gray-900 dark:text-white" x-text="ev.extendedProps.amount"></span>
                    </a>
                </template>
                <p x-show="! dayEvents.length && ! loading" class="text-[0.9375rem] text-gray-500 dark:text-slate-400 py-2">{{ __('messages.nothing_this_day') }}</p>
            </section>
        </div>

        {{-- ── Filters ────────────────────────────────────────────────── --}}
        <x-sheet name="bill-filters" :title="__('messages.filters')">
            <form method="GET" action="{{ route('bills.index') }}" class="space-y-3.5">
                <div class="grid grid-cols-2 gap-2">
                    @foreach(['all' => __('messages.filter_all'), 'this_month' => __('messages.this_month'), 'overdue' => __('messages.legend_late'), 'shared' => __('messages.shared')] as $value => $name)
                        <label class="cursor-pointer"><input type="radio" name="status" value="{{ $value }}" class="sr-only peer" @checked($status === $value)><span class="min-h-11 px-4 rounded-full flex items-center justify-center gap-1.5 text-[0.9375rem] font-medium bg-gray-100 dark:bg-slate-800 text-gray-900 dark:text-white peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500">{{ $name }} <span class="opacity-70 font-normal">{{ $billCounts[$value] }}</span></span></label>
                    @endforeach
                </div>
                <x-rows>
                    <x-row :label="__('messages.category')"><x-pick name="category_id"><option value="">{{ __('messages.all_categories') }}</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>@endforeach</x-pick></x-row>
                    <x-row :label="__('messages.how_often')"><x-pick name="frequency"><option value="">{{ __('messages.all_frequencies') }}</option>@foreach(['once','weekly','biweekly','monthly','bimonthly','quarterly','semiannual','yearly'] as $f)<option value="{{ $f }}" @selected(request('frequency') === $f)>{{ __('messages.freq_' . $f) }}</option>@endforeach</x-pick></x-row>
                </x-rows>
                <x-btn type="submit" size="lg" block>{{ __('messages.show') }}</x-btn>
            </form>
        </x-sheet>
    </div>

    {{-- New bill, beside the list on a computer --}}
    <x-sheet name="new-bill" side :title="__('messages.add_new_bill')" :show="$errors->any() && old('frequency') !== null">
        @include('bills._form', ['bill' => null])
    </x-sheet>
@endsection
