{{--
    Reminder fields, for both "add" and "edit".
    Expects: $action (url), optional $reminder (editing), $onCancel (Alpine expr).
--}}
@php $r = $reminder ?? null; @endphp
<form method="POST" action="{{ $action }}" data-inplace class="grid grid-cols-2 gap-3">
    @csrf
    @if($r) @method('PUT') @endif
    <x-field :label="__('messages.vehicle_reminder_label')" class="col-span-2"><x-input name="label" required maxlength="120" :value="$r?->label" :placeholder="__('messages.vehicle_reminder_label_ph')" :aria-label="__('messages.vehicle_reminder_label')" /></x-field>
    <x-field :label="__('messages.vehicle_due_date')"><x-input type="date" name="due_date" :value="$r?->due_date?->format('Y-m-d')" :aria-label="__('messages.vehicle_due_date')" /></x-field>
    <x-field :label="__('messages.vehicle_due_km')"><x-input name="due_km" data-amount="int" inputmode="numeric" :value="$r?->due_km ? num($r->due_km, 0) : null" :aria-label="__('messages.vehicle_due_km')" /></x-field>
    <x-field :label="__('messages.vehicle_repeat_months')"><x-input type="number" inputmode="numeric" name="interval_months" min="1" :value="$r?->interval_months" :aria-label="__('messages.vehicle_repeat_months')" /></x-field>
    <x-field :label="__('messages.vehicle_repeat_km')"><x-input name="interval_km" data-amount="int" inputmode="numeric" :value="$r?->interval_km ? num($r->interval_km, 0) : null" :aria-label="__('messages.vehicle_repeat_km')" /></x-field>
    <x-form-end :cancel="$onCancel ?? null" class="col-span-2" />
</form>
