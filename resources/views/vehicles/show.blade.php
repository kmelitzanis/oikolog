@extends('layouts.app')
@section('title', $vehicle->name)
@section('hero', 'grey')

{{--
    One vehicle: what is due and the three things you write down come first,
    then three tabs on a phone (summary, history, costs) that sit side by side
    on a computer. A row of the history opens its own form when tapped.
--}}
@section('content')
    @php
        $code = auth()->user()->currency_code ?? 'EUR';
        $perKm = $vehicle->costPerKm();
        $km = fn ($v) => num((int) $v, 0);
        $kmUnit = __('messages.vehicle_odometer_short');
        $icons = \App\Models\VehicleExpense::ICONS;
        $breakdownTotal = collect($breakdown)->sum('amount');
        $avg = $fuel->hasFills() ? $fuel->averageConsumption() : null;
        $card = 'rounded-[30px] bg-white dark:bg-slate-800 p-5';
        $h2 = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $dot = 'shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center';
        $about = collect([$vehicle->fullModel() !== $vehicle->name ? $vehicle->fullModel() : null, $vehicle->year, $vehicle->variant])->filter()->join(', ');
        $dueText = function ($r) use ($km) {
            $left = $r->kmRemaining();
            return collect([
                $r->due_date ? ($r->due_date->isPast() && ! $r->due_date->isToday() ? __('messages.was_for', ['date' => $r->due_date->translatedFormat('j F')]) : $r->due_date->translatedFormat($r->due_date->isCurrentYear() ? 'j F' : 'j F Y')) : null,
                $left === null ? null : ($left < 0 ? __('messages.vehicle_overdue_by_km', ['km' => $km(abs($left))]) : __('messages.vehicle_in_km', ['km' => $km($left)])),
            ])->filter()->join(' ' . __('messages.or') . ' ');
        };
        // Late or close: these go to the top, the rest wait in the summary.
        $pressing = $reminders->filter(fn ($r) => $r->tone() !== 'ok');
        $actions = array_filter([
            $vehicle->is_active ? ['local_gas_station', __('messages.fuel_short'), "\$dispatch('fuel-for', '{$vehicle->id}')"] : null,
            ['build', __('messages.service_short'), "\$dispatch('open-sheet', 'service')"],
            ['payments', __('messages.vehicle_cost_short'), "\$dispatch('open-sheet', 'vehicle-expense')"],
        ]);
        $months = $history->groupBy(fn ($row) => $row['date']?->format('Y-m') ?? '');
        $rowAmount = fn ($row) => $row['type'] === 'service' ? $row['item']->effectiveTotal() : (float) $row['item']->amount;
    @endphp

    <div x-data="{ tab: window._vehicleTab || 'sum' }" x-effect="window._vehicleTab = tab" @if(request('add') === 'fuel') x-init="setTimeout(() => $dispatch('fuel-for', '{{ $vehicle->id }}'), 60)" @endif>
        <x-hero>
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('vehicles.index') }}" aria-label="{{ __('messages.back') }}" class="w-11 h-11 rounded-full bg-white/90 flex items-center justify-center shrink-0"><span class="material-icons-round" aria-hidden="true">arrow_back</span></a>
                <div class="min-w-0 text-center"><h1 class="text-[1.0625rem] font-medium truncate">{{ $vehicle->name }}</h1><p class="text-sm truncate">{{ $about }}@if($vehicle->plate) · {{ $vehicle->plate }}@endif</p></div>
                <a href="{{ route('vehicles.edit', $vehicle) }}" aria-label="{{ __('messages.edit') }}" class="w-11 h-11 rounded-full bg-white/90 flex items-center justify-center shrink-0"><span class="material-icons-round text-xl" aria-hidden="true">edit</span></a>
            </div>
            <button type="button" @click="$dispatch('open-sheet', 'odometer')" aria-label="{{ __('messages.vehicle_update_odometer') }}" class="text-center">
                <span class="block text-[3.125rem] leading-[1.12] tracking-[-0.055em] tabular-nums">{{ $km($vehicle->odometer_km) }} <span class="text-slate-900/70">{{ $kmUnit }}</span></span>
                @if($vehicle->odometer_read_at)<span class="block text-sm">{{ __('messages.on_date', ['date' => $vehicle->odometer_read_at->translatedFormat('j F')]) }}</span>@endif
            </button>
            <div class="grid grid-cols-{{ count($actions) === 3 ? '3' : '2' }} gap-2">
                @foreach($actions as [$icon, $label, $go])
                    <button type="button" @click="{{ $go }}" class="min-h-[74px] rounded-3xl bg-slate-900 text-white flex flex-col items-center justify-center gap-1 text-[0.9375rem] font-medium"><span class="material-icons-round text-[22px]" aria-hidden="true">{{ $icon }}</span>{{ $label }}</button>
                @endforeach
            </div>
        </x-hero>

        <div class="hidden lg:block">
            <x-back-header :href="route('vehicles.index')" :title="$vehicle->name" :subtitle="collect([$about, $vehicle->plate])->filter()->join(' · ')">
                <x-slot:actions>
                    @foreach($actions as [$icon, $label, $go])<x-btn type="button" :variant="$loop->first ? 'primary' : 'outline'" :icon="$icon" x-on:click="{!! $go !!}">{{ $label }}</x-btn>@endforeach
                    <x-icon-btn :href="route('vehicles.edit', $vehicle)" icon="edit" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.edit') }}" />
                </x-slot:actions>
            </x-back-header>
        </div>

        @foreach($pressing as $reminder)
            @php $late = $reminder->tone() === 'overdue'; @endphp
            <div class="mt-2.5 lg:mt-0 lg:mb-3 rounded-[30px] pl-4 pr-2.5 py-2 flex items-center gap-3 {{ $late ? 'bg-red-50 dark:bg-red-900/30' : 'bg-white dark:bg-slate-800' }}">
                <span class="material-icons-round text-[22px] {{ $late ? 'text-red-700 dark:text-red-300' : 'text-gray-700 dark:text-slate-200' }}" aria-hidden="true">notifications</span>
                <span class="flex-1 min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white">{{ $reminder->label }}</span><span class="block text-sm {{ $late ? 'text-red-700 dark:text-red-300' : 'text-gray-500 dark:text-slate-400' }}">{{ $dueText($reminder) }}</span></span>
                <form method="POST" action="{{ route('vehicles.reminders.complete', [$vehicle, $reminder]) }}" data-inplace class="shrink-0">@csrf<button type="submit" aria-label="{{ __('messages.done_short') }}: {{ $reminder->label }}" class="h-11 flex items-center disabled:opacity-50"><span class="h-9 px-3.5 rounded-full text-sm font-medium flex items-center {{ $late ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white' }}">{{ __('messages.done_short') }}</span></button></form>
            </div>
        @endforeach

        <div role="group" aria-label="{{ $vehicle->name }}" class="lg:hidden mt-2.5 mb-2.5 p-1 rounded-full bg-white dark:bg-slate-800 grid grid-cols-3 gap-1">
            @foreach(['sum' => 'tab_summary', 'his' => 'vehicle_section_history', 'cos' => 'tab_costs'] as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'" :aria-pressed="tab === '{{ $key }}'" class="min-h-11 rounded-full text-[0.9375rem] font-medium" :class="tab === '{{ $key }}' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-gray-900 dark:text-white'">{{ __('messages.' . $label) }}</button>
            @endforeach
        </div>

        <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] gap-3 items-start">
            {{-- ── Summary ─────────────────────────────────────────────── --}}
            <div class="min-w-0 space-y-3" :class="tab === 'sum' || 'max-lg:hidden'">
                <section class="hidden lg:block rounded-[30px] bg-amber-500 text-slate-900 p-5">
                    <div class="text-[0.9375rem]">{{ __('messages.vehicle_odometer') }}</div>
                    <div class="flex items-end justify-between gap-3">
                        <div class="text-[3.25rem] leading-[1.14] tracking-[-0.055em] tabular-nums">{{ $km($vehicle->odometer_km) }} <span class="text-slate-900/70">{{ $kmUnit }}</span></div>
                        <button type="button" @click="$dispatch('open-sheet', 'odometer')" class="min-h-11 px-5 mb-1 rounded-full bg-slate-900 text-white text-[0.9375rem] font-medium">{{ __('messages.update_it') }}</button>
                    </div>
                    @if($vehicle->odometer_read_at)<p class="text-[0.9375rem]">{{ __('messages.on_date', ['date' => $vehicle->odometer_read_at->translatedFormat('j F')]) }}@if(($year = $vehicle->kmPerYear()) !== null) · {{ $km($year) }} {{ __('messages.vehicle_km_per_year') }}@endif</p>@endif
                </section>

                <div class="grid grid-cols-2 gap-2">
                    @foreach([
                        [money($vehicle->monthCost(), $code), __('messages.vehicle_per_month')],
                        [money($vehicle->yearCost(), $code), __('messages.vehicle_per_year')],
                        // A dash, not zero: an unmeasured rate must not read like a measured one.
                        ...($avg !== null ? [[num($avg, 1) . ' L', __('messages.per_100_km')]] : []),
                        ...($perKm !== null ? [[money($perKm, $code, 3), __('messages.vehicle_per_km')]] : []),
                    ] as [$value, $label])
                        <div class="rounded-[26px] bg-white dark:bg-slate-800 px-[18px] py-3.5"><div class="text-[1.4375rem] tracking-[-0.04em] text-gray-900 dark:text-white tabular-nums whitespace-nowrap">{{ $value }}</div><div class="text-sm text-gray-500 dark:text-slate-400">{{ $label }}</div></div>
                    @endforeach
                </div>
                @if($fuel->hasFills() && $avg === null)<p class="px-2 text-sm text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_fuel_needs_two_full') }}</p>@endif

                {{-- Reminders --}}
                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-3"><h2 class="{{ $h2 }}">{{ __('messages.vehicle_section_reminders') }}</h2><x-icon-btn type="button" icon="add" class="!w-11 !h-11" title="{{ __('messages.add') }}" aria-label="{{ __('messages.add') }}" x-on:click="$dispatch('open-sheet', 'reminder')" /></div>
                    @forelse($reminders as $reminder)
                        <div x-data="{ open: false }">
                            <button type="button" @click="open = ! open" :aria-expanded="open" class="w-full text-left flex items-center gap-3 min-h-[58px]">
                                <span class="{{ $dot }} {{ $reminder->tone() === 'overdue' ? '!text-red-700 dark:!text-red-300' : '' }}" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $reminder->interval_months || $reminder->interval_km ? 'repeat' : 'notifications' }}</span></span>
                                <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white">{{ $reminder->label }}</span><span class="block text-sm {{ $reminder->tone() === 'overdue' ? 'text-red-700 dark:text-red-300' : 'text-gray-500 dark:text-slate-400' }}">{{ $dueText($reminder) }}</span></span>
                                <span class="material-icons-round text-gray-400 dark:text-slate-500 transition" :class="open && 'rotate-180'" aria-hidden="true">expand_more</span>
                            </button>
                            <template x-if="open"><div class="pt-1 pb-4 space-y-2">
                                @include('vehicles.partials.reminder-form', ['action' => route('vehicles.reminders.update', [$vehicle, $reminder]), 'reminder' => $reminder, 'onCancel' => 'open = false'])
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('vehicles.reminders.complete', [$vehicle, $reminder]) }}" data-inplace>@csrf<x-btn variant="dark">{{ __('messages.done_short') }}</x-btn></form>
                                    <form method="POST" action="{{ route('vehicles.reminders.destroy', [$vehicle, $reminder]) }}" data-inplace data-confirm="{{ __('messages.confirm_delete_named', ['name' => $reminder->label]) }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-btn variant="danger">{{ __('messages.delete') }}</x-btn></form>
                                </div>
                            </div></template>
                        </div>
                    @empty
                        <p class="py-2 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_no_reminders') }}</p>
                    @endforelse
                </section>

                {{-- The car's bills: insurance, road tax, KTEO and tolls that come
                     round on a schedule. Added here or from the bills page. --}}
                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-3"><h2 class="{{ $h2 }}">{{ __('messages.bills') }}</h2><x-icon-btn :href="route('bills.create', ['vehicle_id' => $vehicle->id])" icon="add" class="!w-11 !h-11" title="{{ __('messages.add_bill') }}" aria-label="{{ __('messages.add_bill') }}" /></div>
                    @forelse($bills as $bill)
                        @php $lateBill = $bill->status() === 'overdue'; @endphp
                        <a href="{{ route('bills.show', $bill) }}" class="flex items-center gap-3 min-h-[58px]">
                            <span class="{{ $dot }}" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $icons[\App\Models\Vehicle::costKeyFor($bill)] ?? 'receipt_long' }}</span></span>
                            <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $bill->name }}</span><span class="block text-sm truncate {{ $lateBill ? 'text-red-700 dark:text-red-300' : 'text-gray-500 dark:text-slate-400' }}">{{ collect([$bill->next_due_date?->translatedFormat('j M Y'), __('messages.freq_' . $bill->frequency)])->filter()->join(' · ') }}</span></span>
                            <span class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">{{ money($bill->amount, $code) }}</span>
                        </a>
                    @empty
                        <p class="py-2 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_no_bills') }}</p>
                    @endforelse
                </section>

                {{-- OBD-II only applies to cars. --}}
                @if($vehicle->type === 'car') @include('vehicles.partials.obd-card', ['vehicle' => $vehicle, 'scans' => $scans]) @endif
                @if($vehicle->photoUrl())<img src="{{ $vehicle->photoUrl() }}" alt="{{ $vehicle->name }}" loading="lazy" class="w-full max-h-80 object-cover rounded-[30px]">@endif
            </div>

            <div class="min-w-0 space-y-3" :class="tab === 'sum' && 'max-lg:hidden'">
                {{-- ── Costs: where the money went ─────────────────────── --}}
                <section class="{{ $card }}" :class="tab === 'cos' || 'max-lg:hidden'">
                    <div class="flex items-baseline justify-between gap-3 mb-1"><h2 class="{{ $h2 }}">{{ __('messages.vehicle_costs_last_year') }}</h2><span class="text-[0.9375rem] text-gray-500 dark:text-slate-400 tabular-nums shrink-0">{{ money($breakdownTotal, $code) }}</span></div>
                    @forelse($breakdown as $category => $row)
                        @php $pct = $breakdownTotal > 0 ? round($row['amount'] / $breakdownTotal * 100) : 0; @endphp
                        <div class="py-2">
                            <div class="flex justify-between gap-3 text-base text-gray-900 dark:text-white tabular-nums"><span class="truncate">{{ __('messages.vehicle_expense_' . $category) }} <span class="text-sm text-gray-500 dark:text-slate-400">{{ trans_choice('messages.times_count', $row['count'], ['count' => $row['count']]) }}</span></span><span class="font-medium shrink-0">{{ money($row['amount'], $code) }}</span></div>
                            <div class="mt-1.5 h-2.5 rounded-full bg-gray-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full {{ $loop->first ? 'bg-amber-500' : 'bg-slate-900 dark:bg-white' }}" style="width: {{ max(1, $pct) }}%"></div></div>
                        </div>
                    @empty
                        <p class="py-2 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_no_expenses') }}</p>
                    @endforelse
                </section>

                {{-- Fuel: what the car drinks and what that costs --}}
                @if($fuel->hasFills())
                    @php $fuelYear = $fuel->since(\Carbon\Carbon::today()->subYear()); $fuelPerKm = $fuel->costPerKm(); $avgPrice = $fuel->averagePricePerLitre(); @endphp
                    <section class="{{ $card }}" :class="tab === 'cos' || 'max-lg:hidden'">
                        <h2 class="{{ $h2 }} mb-1">{{ __('messages.vehicle_section_fuel') }}</h2>
                        <dl class="divide-y divide-gray-100 dark:divide-slate-700 text-[0.9375rem]">
                            @foreach(array_filter([
                                __('messages.fuel_consumption') => $avg === null ? null : num($avg, 1) . ' L/100km',
                                __('messages.fuel_litre_price') => $avgPrice === null ? null : money($avgPrice, $code, 3),
                                __('messages.fuel_per_km') => $fuelPerKm === null ? null : money($fuelPerKm, $code, 3),
                                __('messages.fuel_year_litres') => num($fuelYear['litres'], 0) . ' L',
                            ]) as $key => $val)
                                <div class="flex items-center justify-between gap-4 min-h-12"><dt class="text-gray-500 dark:text-slate-400">{{ $key }}</dt><dd class="font-medium tabular-nums text-gray-900 dark:text-white">{{ $val }}</dd></div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                {{-- ── History: services, costs and paid bills, by month ── --}}
                <section class="{{ $card }}" :class="tab === 'his' || 'max-lg:hidden'">
                    <h2 class="{{ $h2 }} hidden lg:block mb-2">{{ __('messages.vehicle_section_history') }}</h2>
                    @forelse($months as $rows)
                        <div class="flex items-baseline justify-between gap-3 text-[0.9375rem] text-gray-500 dark:text-slate-400 {{ $loop->first ? '' : 'mt-4' }}"><h3>{{ $rows->first()['date']?->translatedFormat($rows->first()['date']->isCurrentYear() ? 'F' : 'F Y') }}</h3><span class="tabular-nums">{{ money($rows->sum($rowAmount), $code) }}</span></div>
                        @foreach($rows as $row)
                            @php
                                $item = $row['item'];
                                $type = $row['type'];
                                $isFuel = $type === 'expense' && $item->isFuel();
                                $costKey = $type === 'payment' ? \App\Models\Vehicle::costKeyFor($item->bill) : ($type === 'service' ? 'service' : $item->category);
                                $title = match (true) {
                                    $type === 'service' => $item->shop ?: __('messages.vehicle_expense_service'),
                                    $isFuel && (bool) $item->station => $item->station,
                                    default => __('messages.vehicle_expense_' . $costKey),
                                };
                                $lines = $type === 'service' ? collect($item->lines ?? []) : collect();
                                $consumption = $isFuel ? $fuel->consumptionFor($item) : null;
                                $sub = collect([
                                    $row['date']?->translatedFormat('j M'),
                                    $isFuel && $item->litres ? qty($item->litres) . ' L' . ($item->is_full_tank ? '' : ' (' . __('messages.vehicle_fuel_partial') . ')') : null,
                                    $consumption !== null ? num($consumption, 1) . ' L/100km' : null,
                                    $type !== 'payment' && $item->odometer_km ? $km($item->odometer_km) . ' ' . $kmUnit : null,
                                    $type === 'payment' ? $item->bill->provider?->name : ($type === 'expense' ? $item->provider?->name : null),
                                    $type === 'payment' ? __('messages.vehicle_from_bill') : null,
                                    $lines->isNotEmpty() ? $lines->pluck('what')->filter()->join(', ') : null,
                                    $type === 'expense' ? $item->note : null,
                                ])->filter()->join(' · ');
                            @endphp
                            @if($type === 'payment')
                                <a href="{{ route('bills.show', $item->bill) }}" class="flex items-center gap-3 min-h-[58px] py-1.5">
                                    <span class="{{ $dot }}" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $icons[$costKey] ?? 'receipt_long' }}</span></span>
                                    <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $title }}</span><span class="block text-sm text-gray-500 dark:text-slate-400">{{ $sub }}</span></span>
                                    <span class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">{{ money($item->amount, $code) }}</span>
                                </a>
                                @continue
                            @endif
                            @php
                                $base = $type === 'service' ? 'vehicles.services' : 'vehicles.expenses';
                                $amount = $rowAmount($row);
                                $form = $type === 'service' ? 'service' : ($isFuel ? 'fuel' : 'expense');
                            @endphp
                            <div x-data="{ open: false }">
                                <button type="button" @click="open = ! open" :aria-expanded="open" class="w-full text-left flex items-center gap-3 min-h-[58px] py-1.5">
                                    <span class="{{ $dot }}" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $type === 'service' ? 'build' : ($icons[$costKey] ?? 'payments') }}</span></span>
                                    <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $title }}</span><span class="block text-sm text-gray-500 dark:text-slate-400 line-clamp-2">{{ $sub }}</span></span>
                                    @if($amount > 0)<span class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">{{ money($amount, $code) }}</span>@endif
                                </button>
                                <template x-if="open"><div class="pt-1 pb-4 space-y-2">
                                    @include('vehicles.partials.' . $form . '-form', ['action' => route($base . '.update', [$vehicle, $item]), ($type === 'service' ? 'service' : 'expense') => $item, 'onCancel' => 'open = false', 'providers' => $providers])
                                    <form method="POST" action="{{ route($base . '.destroy', [$vehicle, $item]) }}" data-inplace data-confirm="{{ __('messages.confirm_delete') }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-btn variant="danger">{{ __('messages.delete') }}</x-btn></form>
                                </div></template>
                            </div>
                        @endforeach
                    @empty
                        <p class="py-2 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_no_history') }}</p>
                    @endforelse
                </section>
            </div>
        </div>

        <x-sheet name="service" :title="__('messages.service_short')" :subtitle="$vehicle->name">@include('vehicles.partials.service-form', ['action' => route('vehicles.services.store', $vehicle), 'service' => null, 'onCancel' => null])</x-sheet>
        <x-sheet name="vehicle-expense" :title="__('messages.vehicle_add_expense')" :subtitle="$vehicle->name">@include('vehicles.partials.expense-form', ['action' => route('vehicles.expenses.store', $vehicle), 'expense' => null, 'onCancel' => null, 'providers' => $providers])</x-sheet>
        <x-sheet name="reminder" :title="__('messages.reminder_new')" :subtitle="$vehicle->name">@include('vehicles.partials.reminder-form', ['action' => route('vehicles.reminders.store', $vehicle), 'reminder' => null, 'onCancel' => null])</x-sheet>
        {{-- On its own: the odometer changes weekly, the rest never. --}}
        <x-sheet name="odometer" :title="__('messages.km_now')" :subtitle="$vehicle->name">
            <form method="POST" action="{{ route('vehicles.odometer', $vehicle) }}" data-inplace class="space-y-3.5">
                @csrf
                <label class="flex items-baseline gap-2 rounded-3xl bg-gray-100 dark:bg-slate-800 px-[18px] py-3 focus-within:ring-2 focus-within:ring-amber-500"><input name="odometer_km" data-amount="int" type="text" inputmode="numeric" required autocomplete="off" value="{{ $km($vehicle->odometer_km) }}" aria-label="{{ __('messages.vehicle_odometer') }}" class="flex-1 min-w-0 bg-transparent border-0 outline-none p-0 text-[2.625rem] leading-[1.15] tracking-[-0.05em] tabular-nums text-gray-900 dark:text-white"><span class="text-[1.75rem] text-gray-500 dark:text-slate-400">{{ $kmUnit }}</span></label>
                <x-save-bar />
            </form>
        </x-sheet>
    </div>
@endsection
