{{--
    Service (workshop receipt) fields, for both "add" and "edit".
    Expects: $action, optional $service, $onCancel (Alpine expr).
    Receipt lines are added client-side: a bill has as many rows as it has.
--}}
@php
    $sv = $service ?? null;
    $lines = collect($sv?->lines ?? [])->map(fn($l) => ['what' => $l['what'] ?? '', 'cost' => isset($l['cost']) && (float) $l['cost'] > 0 ? num($l['cost']) : ''])->values()->all() ?: [['what' => '', 'cost' => '']];
    $small = 'min-w-0 min-h-12 rounded-2xl bg-gray-100 dark:bg-slate-700 border border-transparent focus:border-amber-500 outline-none px-4 text-base sm:text-[0.9375rem] text-gray-900 dark:text-white';
@endphp
<form method="POST" action="{{ $action }}" data-inplace x-data="{ lines: @js($lines) }" class="space-y-3">
    @csrf
    @if($sv) @method('PUT') @endif
    <div class="grid grid-cols-2 gap-3">
        <x-field :label="__('messages.vehicle_service_total')"><x-input name="total" data-amount inputmode="decimal" :placeholder="num(0)" :value="$sv && (float) $sv->total > 0 ? num($sv->total) : null" :aria-label="__('messages.vehicle_service_total')" /></x-field>
        <x-field :label="__('messages.when')"><x-input type="date" name="performed_at" required :value="($sv?->performed_at ?? now())->format('Y-m-d')" :aria-label="__('messages.when')" /></x-field>
        <x-field :label="__('messages.vehicle_service_shop')"><x-input name="shop" maxlength="120" :value="$sv?->shop" :aria-label="__('messages.vehicle_service_shop')" /></x-field>
        <x-field :label="__('messages.vehicle_odometer')"><x-input name="odometer_km" data-amount="int" inputmode="numeric" :value="$sv?->odometer_km ? num($sv->odometer_km, 0) : null" :aria-label="__('messages.vehicle_odometer')" /></x-field>
    </div>

    <div class="space-y-2">
        <span class="block text-sm font-medium text-gray-600 dark:text-slate-300">{{ __('messages.what_was_done') }}</span>
        <template x-for="(line, i) in lines" :key="i">
            <div class="flex gap-2">
                <input type="text" :name="`lines[${i}][what]`" x-model="line.what" maxlength="120" placeholder="{{ __('messages.vehicle_service_line') }}" aria-label="{{ __('messages.vehicle_service_line') }}" class="{{ $small }} flex-1">
                <input type="text" inputmode="decimal" data-amount :name="`lines[${i}][cost]`" x-model="line.cost" placeholder="{{ __('messages.vehicle_service_cost') }}" aria-label="{{ __('messages.vehicle_service_cost') }}" class="{{ $small }} w-24">
                <button type="button" @click="lines.splice(i, 1)" x-show="lines.length > 1" class="w-11 shrink-0 flex items-center justify-center text-gray-500 dark:text-slate-400" aria-label="{{ __('messages.delete') }}"><span class="material-icons-round" aria-hidden="true">close</span></button>
            </div>
        </template>
        <x-btn type="button" variant="ghost" icon="add" x-on:click="lines.push({ what: '', cost: '' })">{{ __('messages.vehicle_service_line') }}</x-btn>
    </div>
    <x-form-end :cancel="$onCancel ?? null" />
</form>
