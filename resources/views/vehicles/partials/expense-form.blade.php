{{--
    Expense fields, for both "add" and "edit".
    Expects: $action, optional $expense, $onCancel (Alpine expr), $providers
    (vehicle cost => [{id, name}], from VehicleController::providersByCost()).

    Insurance, road tax and KTEO come round on a schedule. Ticking "recurring"
    when adding one makes it a bill (see VehicleController::recordAsBill()),
    so the bills list reminds you next time. Only offered when adding: an
    expense already on the car stays one.
--}}
@php
    $e = $expense ?? null;
    $providers = $providers ?? [];
    $withProvider = \App\Models\VehicleExpense::WITH_PROVIDER;
    $recurring = \App\Models\VehicleExpense::RECURRING;
@endphp
<form method="POST" action="{{ $action }}" data-inplace class="grid grid-cols-2 gap-3"
      x-data="{ cat: @js($e?->category ?? 'service'), recurring: false, withProvider: @js($withProvider), recurringCats: @js($recurring) }">
    @csrf
    @if($e) @method('PUT') @endif
    <x-field :label="__('messages.category')" class="col-span-2"><x-input as="select" name="category" x-model="cat" :aria-label="__('messages.category')">
        {{-- Fill-ups have a form of their own, the fuel log. --}}
        @foreach(array_diff(\App\Models\VehicleExpense::CATEGORIES, ['fuel']) as $c)<option value="{{ $c }}" @selected(($e?->category ?? 'service') === $c)>{{ __('messages.vehicle_expense_' . $c) }}</option>@endforeach
    </x-input></x-field>
    <x-field :label="__('messages.amount')"><x-input name="amount" data-amount inputmode="decimal" required :placeholder="num(0)" :value="$e ? num($e->amount) : null" :aria-label="__('messages.amount')" /></x-field>
    <x-field :label="__('messages.when')"><x-input type="date" name="spent_at" required :value="($e?->spent_at ?? now())->format('Y-m-d')" :aria-label="__('messages.when')" /></x-field>

    {{-- One select per cost, so each lists only its own providers; the
         hidden ones are disabled and not sent. --}}
    @foreach($withProvider as $key)
        <x-field :label="__('messages.provider')" x-show="cat === '{{ $key }}'" x-cloak class="col-span-2"><x-input as="select" name="provider_id" x-bind:disabled="cat !== '{{ $key }}'" :aria-label="__('messages.provider')">
            <option value="">{{ __('messages.optional') }}</option>
            @foreach($providers[$key] ?? [] as $p)<option value="{{ $p['id'] }}" @selected($e?->provider_id === $p['id'])>{{ $p['name'] }}</option>@endforeach
        </x-input></x-field>
    @endforeach
    <x-field :label="__('messages.vehicle_odometer')"><x-input name="odometer_km" data-amount="int" inputmode="numeric" :value="$e?->odometer_km ? num($e->odometer_km, 0) : null" :aria-label="__('messages.vehicle_odometer')" /></x-field>
    <x-field :label="__('messages.note')"><x-input name="note" maxlength="255" :value="$e?->note" :aria-label="__('messages.note')" /></x-field>

    @unless($e)
        <div x-show="recurringCats.includes(cat)" x-cloak class="col-span-2 space-y-3">
            <label class="flex items-center gap-3 min-h-12 cursor-pointer"><span class="flex-1"><span class="block text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.vehicle_recurring') }}</span><span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_recurring_hint') }}</span></span><input type="checkbox" name="recurring" value="1" x-model="recurring" class="switch"></label>
            <x-field :label="__('messages.how_often')" x-show="recurring" x-cloak><x-input as="select" name="frequency" x-bind:disabled="!recurring" x-bind:required="recurring" :aria-label="__('messages.how_often')">
                @foreach(\App\Models\VehicleExpense::FREQUENCIES as $f)<option value="{{ $f }}" @selected($f === 'yearly')>{{ __('messages.freq_' . $f) }}</option>@endforeach
            </x-input></x-field>
        </div>
    @endunless
    <x-form-end :cancel="$onCancel ?? null" class="col-span-2" />
</form>
