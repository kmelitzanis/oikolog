{{--
    A fill-up being changed. New ones go through the fuel sheet of
    partials/quick-sheets; this form has every field, for corrections.
    Expects: $action, $expense, $onCancel (Alpine expr).
--}}
@php $e = $expense; $price = $e->pricePerLitre(); @endphp
<form method="POST" action="{{ $action }}" data-inplace class="grid grid-cols-2 gap-3">
    @csrf
    @method('PUT')
    <input type="hidden" name="category" value="fuel">
    <x-field :label="__('messages.you_paid')"><x-input name="amount" data-amount inputmode="decimal" required :value="num($e->amount)" :aria-label="__('messages.you_paid')" /></x-field>
    <x-field :label="__('messages.vehicle_litres')"><x-input name="litres" data-amount="fine" inputmode="decimal" required :value="$e->litres !== null ? qty($e->litres) : null" :aria-label="__('messages.vehicle_litres')" /></x-field>
    <x-field :label="__('messages.when')"><x-input type="date" name="spent_at" required :value="$e->spent_at->format('Y-m-d')" :aria-label="__('messages.when')" /></x-field>
    <x-field :label="__('messages.vehicle_odometer')"><x-input name="odometer_km" data-amount="int" inputmode="numeric" :value="$e->odometer_km ? num($e->odometer_km, 0) : null" :aria-label="__('messages.vehicle_odometer')" /></x-field>
    <x-field :label="__('messages.vehicle_fuel_station')"><x-input name="station" maxlength="120" :value="$e->station" :aria-label="__('messages.vehicle_fuel_station')" /></x-field>
    <x-field :label="__('messages.vehicle_fuel_type')"><x-input as="select" name="fuel_type" :aria-label="__('messages.vehicle_fuel_type')">
        <option value="">{{ __('messages.optional') }}</option>
        @foreach(\App\Models\VehicleExpense::FUEL_TYPES as $type)<option value="{{ $type }}" @selected($e->fuel_type === $type)>{{ __('messages.vehicle_fuel_' . $type) }}</option>@endforeach
    </x-input></x-field>
    <x-field :label="__('messages.note')" class="col-span-2"><x-input name="note" maxlength="255" :value="$e->note" :aria-label="__('messages.note')" /></x-field>
    <label class="col-span-2 flex items-center gap-3 min-h-12 cursor-pointer"><span class="flex-1"><span class="block text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.filled_up') }}</span><span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.filled_up_hint') }}</span></span>
        {{-- Unchecked sends 0 rather than nothing: nothing means "a full tank". --}}
        <input type="hidden" name="is_full_tank" value="0"><input type="checkbox" name="is_full_tank" value="1" class="switch" @checked($e->is_full_tank)></label>
    <x-form-end :cancel="$onCancel" class="col-span-2" />
</form>
