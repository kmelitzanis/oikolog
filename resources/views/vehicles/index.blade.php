@extends('layouts.app')
@section('title', __('messages.vehicles'))

{{-- One card per vehicle, with the single most pressing reminder on it, so the
     page answers "is anything due?" without opening anything. --}}
@section('content')
    @php $code = auth()->user()->currency_code ?? 'EUR'; @endphp
    <x-page-header :title="__('messages.vehicles')"><x-slot:actions><x-btn :href="route('vehicles.create')" icon="add">{{ __('messages.add_vehicle') }}</x-btn></x-slot:actions></x-page-header>

    @if($vehicles->isEmpty())
        <x-card><x-empty-state icon="directions_car" :title="__('messages.no_vehicles')" :text="__('messages.no_vehicles_hint')"><x-btn :href="route('vehicles.create')" icon="add">{{ __('messages.add_vehicle') }}</x-btn></x-empty-state></x-card>
    @else
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 items-start">
            @foreach($vehicles as $vehicle)
                @php
                    $next = $vehicle->nextReminder();
                    $late = $next?->tone() === 'overdue';
                    $about = collect([$vehicle->fullModel() !== $vehicle->name ? $vehicle->fullModel() : null, $vehicle->year, $vehicle->variant])->filter()->join(', ');
                @endphp
                <a href="{{ route('vehicles.show', $vehicle) }}" class="block rounded-[30px] bg-white dark:bg-slate-800 p-5 {{ $vehicle->is_active ? '' : 'opacity-60' }}">
                    @if($vehicle->photoUrl())<img src="{{ $vehicle->photoUrl() }}" alt="" class="w-full h-40 object-cover rounded-[20px] mb-4">@endif
                    <div class="flex items-center gap-3">
                        @unless($vehicle->photoUrl())<span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $vehicle->icon() }}</span></span>@endunless
                        <div class="flex-1 min-w-0"><h2 class="text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white truncate">{{ $vehicle->name }}</h2><p class="text-sm text-gray-500 dark:text-slate-400 truncate">{{ collect([$about, $vehicle->plate])->filter()->join(' · ') }}</p></div>
                    </div>
                    <div class="flex items-end justify-between gap-3 mt-4">
                        <div class="text-[2rem] leading-none tracking-[-0.05em] tabular-nums text-gray-900 dark:text-white">{{ num($vehicle->odometer_km, 0) }} <span class="text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_odometer_short') }}</span></div>
                        <div class="text-right text-sm text-gray-500 dark:text-slate-400"><span class="block text-base font-medium tabular-nums text-gray-900 dark:text-white">{{ money($vehicle->monthCost(), $code) }}</span>{{ __('messages.vehicle_per_month') }}</div>
                    </div>
                    @if($next)
                        <div class="mt-4 rounded-[20px] px-3.5 py-2.5 flex items-center gap-2.5 text-[0.9375rem] {{ $late ? 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300' : 'bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white' }}">
                            <span class="material-icons-round text-xl" aria-hidden="true">notifications</span><span class="flex-1 min-w-0 font-medium truncate">{{ $next->label }}</span>
                            <span class="shrink-0 text-sm">{{ $next->due_date ? $next->due_date->translatedFormat($next->due_date->isCurrentYear() ? 'j M' : 'j M Y') : ($next->due_km !== null ? num($next->due_km, 0) . ' ' . __('messages.vehicle_odometer_short') : '') }}</span>
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
@endsection
