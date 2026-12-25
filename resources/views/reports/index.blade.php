@extends('layouts.app')
@section('title', __('messages.reports'))

@section('content')
    @php
        $money = fn ($v) => money($v, $currency);
        $months = collect($monthly);
        $monthLabels = $months->map(fn ($m) => $m['month']->translatedFormat('M y'))->values()->all();
        $col = fn ($key) => $months->pluck($key)->values()->all();
        $sectionLabel = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';

        // The donut keeps the six largest categories and folds the rest.
        $topCats = $categories->take(6);
        $restCats = round($categories->slice(6)->sum('amount'), 2);
        $catLabels = $topCats->pluck('label')->all();
        $catValues = $topCats->pluck('amount')->all();
        if ($restCats > 0) {
            $catLabels[] = __('messages.expense_category_other') . ' (+' . $categories->slice(6)->count() . ')';
            $catValues[] = $restCats;
        }

        // Likewise for income: past six names the legend runs over the ring.
        $topSources = $incomeSources->take(5);
        $sourceLabels = $topSources->keys()->all();
        $sourceValues = $topSources->values()->all();
        if ($incomeSources->count() > 5) {
            $sourceLabels[] = __('messages.expense_category_other') . ' (+' . ($incomeSources->count() - 5) . ')';
            $sourceValues[] = round($incomeSources->slice(5)->sum(), 2);
        }
    @endphp

    <x-page-header :title="__('messages.reports')">
        <x-slot:actions>
            <x-btn :href="route('reports.export', $report->query())" variant="outline" icon="download">
                {{ __('messages.reports_export') }}
            </x-btn>
        </x-slot:actions>
    </x-page-header>

    {{-- Period: the presets, or any two days. --}}
    @php
        $pill = 'shrink-0 h-11 px-4 rounded-full text-[0.9375rem] font-medium flex items-center gap-1.5 transition cursor-pointer';
        $pillOn = 'bg-slate-900 text-white dark:bg-white dark:text-slate-900';
        $pillOff = 'bg-white dark:bg-slate-800 text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-slate-700';
        $isCustom = $report->period === 'custom';
    @endphp
    <div x-data="{ custom: @js($isCustom) }" class="mb-3">
        <nav aria-label="{{ __('messages.reports_period') }}" class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1 [scrollbar-width:none]">
            @foreach($periods as $key => $label)
                <a href="{{ route('reports.index', ['period' => $key]) }}"
                   @if($key === $report->period) aria-current="page" @endif
                   class="{{ $pill }} {{ $key === $report->period ? $pillOn : $pillOff }}">
                    {{ $label }}
                </a>
            @endforeach
            <button type="button" @click="custom = !custom" :aria-expanded="custom"
                    class="{{ $pill }} {{ $isCustom ? $pillOn : $pillOff }}">
                <span class="material-icons-round !text-[18px]">date_range</span>
                {{ $isCustom ? $report->label() : __('messages.reports_custom') }}
            </button>
        </nav>

        <form x-show="custom" x-cloak method="GET" action="{{ route('reports.index') }}"
              class="mt-3 flex flex-wrap items-end gap-3 rounded-3xl bg-white dark:bg-slate-800 p-4">
            <input type="hidden" name="period" value="custom">
            <label class="flex-1 min-w-[9rem]">
                <span class="block text-sm font-medium text-gray-500 dark:text-slate-400 mb-1.5">{{ __('messages.reports_from') }}</span>
                <x-input type="date" name="from" required max="{{ now()->toDateString() }}"
                         value="{{ $report->from->toDateString() }}" />
            </label>
            <label class="flex-1 min-w-[9rem]">
                <span class="block text-sm font-medium text-gray-500 dark:text-slate-400 mb-1.5">{{ __('messages.reports_to') }}</span>
                <x-input type="date" name="to" required
                         value="{{ $report->to->toDateString() }}" />
            </label>
            <x-btn icon="check">{{ __('messages.reports_apply') }}</x-btn>
        </form>
    </div>

    {{-- Totals: what was spent leads, the rest explains it. --}}
    <div class="grid grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr] gap-2 lg:gap-3 mb-3">
        <section class="col-span-2 lg:col-span-1 rounded-[30px] bg-amber-500 text-slate-900 p-5">
            <div class="text-[0.9375rem]">{{ __('messages.reports_spent') }}</div>
            <x-big-amount :value="$totals['spent']" :currency="$currency" quiet="text-slate-900/70" class="block text-[2.875rem] leading-[1.14] !tracking-[-0.055em]" />
        </section>
        @foreach([
            [__('messages.income'), $totals['income'], false, null],
            [__('messages.reports_net'), $totals['net'], $totals['net'] < 0, $totals['savings_rate'] !== null && $totals['savings_rate'] > 0 ? __('messages.reports_savings_rate', ['percent' => $totals['savings_rate']]) : null],
            [__('messages.reports_average'), $totals['average'], false, null],
        ] as [$label, $value, $bad, $hint])
            <section class="rounded-[26px] lg:rounded-[30px] bg-white dark:bg-slate-800 px-[18px] py-4 lg:p-5 {{ $loop->last ? 'col-span-2 lg:col-span-1' : '' }}">
                <div class="text-sm lg:text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ $label }}</div>
                <x-big-amount :value="$value" :currency="$currency" class="block text-[1.4375rem] lg:text-[1.75rem] leading-snug {{ $bad ? 'text-red-700 dark:text-red-300' : 'text-gray-900 dark:text-white' }}" quiet="opacity-70" />
                @if($hint)<div class="text-sm text-gray-500 dark:text-slate-400">{{ $hint }}</div>@endif
            </section>
        @endforeach
    </div>

    {{-- Income against spending --}}
    <x-card class="mb-3 !rounded-[30px]">
        <div class="mb-2">
            <h2 class="{{ $sectionLabel }}">{{ __('messages.reports_income_vs_spending') }}</h2>
            <span class="block text-sm text-gray-400 dark:text-slate-500">{{ __('messages.reports_income_note') }}</span>
        </div>
        <x-chart type="area" :height="300" :currency="$currency" :categories="$monthLabels"
                 :colors="['ink', 'amber']"
                 :series="[
                    ['name' => __('messages.income'), 'data' => $col('income')],
                    ['name' => __('messages.reports_spent'), 'data' => $col('spent')],
                 ]" />
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-3 mb-3">
        <x-card class="!rounded-[30px] min-w-0">
            <h2 class="{{ $sectionLabel }} mb-2">{{ __('messages.reports_spending_by_month') }}</h2>
            <x-chart type="bar" stacked :height="300" :currency="$currency" :categories="$monthLabels"
                     :colors="['amber', 'ink', 'stone']"
                     :series="[
                        ['name' => __('messages.bills'), 'data' => $col('bills')],
                        ['name' => __('messages.expenses_menu'), 'data' => $col('purchases')],
                        ['name' => __('messages.vehicles'), 'data' => $col('vehicles')],
                     ]" />
        </x-card>
        <x-card class="!rounded-[30px] min-w-0">
            <h2 class="{{ $sectionLabel }} mb-2">{{ __('messages.reports_by_category') }}</h2>
            <x-chart type="donut" :height="300" :currency="$currency"
                     :labels="$catLabels" :series="$catValues" :total-label="__('messages.reports_total')" />
        </x-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-3 mb-3">
        <x-card class="!rounded-[30px] min-w-0">
            <h2 class="{{ $sectionLabel }} mb-2">{{ __('messages.reports_top_bills') }}</h2>
            <x-chart type="bar" horizontal :legend="false" :currency="$currency"
                     :height="max(220, $topBills->count() * 42)"
                     :categories="$topBills->keys()->all()"
                     :series="[['name' => __('messages.bills'), 'data' => $topBills->values()->all()]]" />
        </x-card>
        <x-card class="!rounded-[30px] min-w-0">
            <h2 class="{{ $sectionLabel }} mb-2">{{ __('messages.reports_income_sources') }}</h2>
            <x-chart type="donut" :height="300" :currency="$currency"
                     :labels="$sourceLabels" :series="$sourceValues"
                     :total-label="__('messages.reports_total')" />
        </x-card>
    </div>

    {{-- The same figures as a table: readable without the charts, and checkable. --}}
    <x-card flush class="overflow-hidden !rounded-[30px]">
        <h2 class="{{ $sectionLabel }} px-5 pt-5 pb-3">{{ __('messages.reports_monthly_table') }}</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-[0.9375rem] whitespace-nowrap">
                <thead>
                    <tr class="text-left text-sm text-gray-400 dark:text-slate-500 border-y border-gray-100 dark:border-slate-700">
                        <th class="px-5 py-2.5 font-medium">{{ __('messages.reports_month') }}</th>
                        <th class="px-3 py-2.5 font-medium text-right">{{ __('messages.bills') }}</th>
                        <th class="px-3 py-2.5 font-medium text-right">{{ __('messages.expenses_menu') }}</th>
                        <th class="px-3 py-2.5 font-medium text-right">{{ __('messages.vehicles') }}</th>
                        <th class="px-3 py-2.5 font-medium text-right">{{ __('messages.reports_spent') }}</th>
                        <th class="px-3 py-2.5 font-medium text-right">{{ __('messages.income') }}</th>
                        <th class="px-5 py-2.5 font-medium text-right">{{ __('messages.reports_net') }}</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700 dark:text-slate-300">
                    @foreach($months->reverse() as $m)
                        <tr class="border-b border-gray-100 dark:border-slate-700/60">
                            <td class="px-5 py-2.5 font-medium text-gray-900 dark:text-white">{{ $m['month']->translatedFormat('F Y') }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ num($m['bills']) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ num($m['purchases']) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ num($m['vehicles']) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums font-medium">{{ num($m['spent']) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ num($m['income']) }}</td>
                            <td class="px-5 py-2.5 text-right tabular-nums font-medium {{ $m['net'] < 0 ? 'text-red-700 dark:text-red-300' : '' }}">{{ num($m['net']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-semibold text-gray-900 dark:text-white bg-gray-50 dark:bg-slate-700/30">
                        <td class="px-5 py-3">{{ __('messages.reports_total') }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ num($totals['bills']) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ num($totals['purchases']) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ num($totals['vehicles']) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ num($totals['spent']) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ num($totals['income']) }}</td>
                        <td class="px-5 py-3 text-right tabular-nums">{{ num($totals['net']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>
@endsection
