@extends('layouts.app')
@section('title', $editing ? $vehicle->name : __('messages.add_vehicle'))

@section('content')
    @php
        $kmOld = fn ($field) => is_numeric($v = old($field, $vehicle->$field)) && $v ? num($v, 0) : $v;
        $more = $editing && ($vehicle->purchase_km || $vehicle->purchase_date || $vehicle->insurer || $vehicle->insurance_due || $vehicle->notes);
    @endphp
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="$editing ? route('vehicles.show', $vehicle) : route('vehicles.index')" :title="$editing ? $vehicle->name : __('messages.add_vehicle')">
            @if($editing)
                <x-slot:actions><form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $vehicle->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-icon-btn tone="danger" icon="delete" title="{{ __('messages.delete') }}" aria-label="{{ __('messages.delete') }}" /></form></x-slot:actions>
            @endif
        </x-back-header>

        {{-- enctype matters: the photo is part of this form, not a second step. --}}
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" class="space-y-3.5">
            @csrf
            @if($editing) @method('PUT') @endif

            <div class="rounded-3xl bg-white dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700">
                <label class="block px-[18px] py-3"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_name') }}</span>
                    <input name="name" required value="{{ old('name', $vehicle->name) }}" placeholder="Toyota Yaris" class="w-full min-w-0 bg-transparent border-0 outline-none p-0 text-[1.3125rem] font-medium tracking-[-0.025em] text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500">
                    @error('name')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
                <x-row :label="__('messages.vehicle_odometer')" name="odometer_km"><x-pick as="input" name="odometer_km" data-amount="int" inputmode="numeric" autocomplete="off" value="{{ $kmOld('odometer_km') }}" placeholder="0" /></x-row>
                <x-row :label="__('messages.vehicle_type')" name="type"><x-pick name="type" required>@foreach(\App\Models\Vehicle::TYPES as $t)<option value="{{ $t }}" @selected(old('type', $vehicle->type ?? 'car') === $t)>{{ __('messages.vehicle_type_' . $t) }}</option>@endforeach</x-pick></x-row>
                <x-row :label="__('messages.vehicle_plate')" name="plate"><x-pick as="input" name="plate" maxlength="20" value="{{ old('plate', $vehicle->plate) }}" placeholder="ΙΚΑ 4821" /></x-row>
            </div>

            <x-rows>
                @foreach(['brand' => 'Toyota', 'model' => 'Yaris', 'year' => date('Y'), 'variant' => __('messages.vehicle_variant_ph')] as $field => $ph)
                    <x-row :label="__('messages.vehicle_' . $field)" :name="$field"><x-pick as="input" :name="$field" :type="$field === 'year' ? 'number' : 'text'" :min="$field === 'year' ? 1900 : null" :max="$field === 'year' ? date('Y') + 1 : null" value="{{ old($field, $vehicle->$field) }}" placeholder="{{ $ph }}" /></x-row>
                @endforeach
                <div class="px-[18px] py-3" x-data="{ picked: '' }">
                    <label class="flex items-center gap-3 min-h-[42px] cursor-pointer"><span class="flex-1 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_photo') }}</span>
                        <span class="min-w-0 truncate text-[0.9375rem] font-medium text-gray-900 dark:text-white" x-text="picked || @js($vehicle->photoUrl() ? __('messages.change') : __('messages.choose'))"></span><span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">photo_camera</span>
                        <input type="file" name="photo" accept="image/*" class="sr-only" @change="picked = $event.target.files[0]?.name || ''"></label>
                    @if($editing && $vehicle->photoUrl())<img src="{{ $vehicle->photoUrl() }}" alt="" class="w-full h-36 object-cover rounded-[20px] mt-2">@endif
                    @error('photo')<p class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</p>@enderror
                </div>
            </x-rows>

            <details class="group" @if($more || $errors->any()) open @endif>
                <summary class="list-none [&::-webkit-details-marker]:hidden cursor-pointer min-h-11 px-1.5 flex items-center gap-1 text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.more_details') }}<span class="material-icons-round transition group-open:rotate-180" aria-hidden="true">expand_more</span></summary>
                <x-rows class="mt-1">
                    <x-row :label="__('messages.vehicle_purchase_km')" name="purchase_km" :hint="__('messages.vehicle_purchase_km_hint')"><x-pick as="input" name="purchase_km" data-amount="int" inputmode="numeric" autocomplete="off" value="{{ $kmOld('purchase_km') }}" placeholder="{{ __('messages.optional') }}" /></x-row>
                    <x-row :label="__('messages.vehicle_purchase_date')" name="purchase_date"><x-pick as="input" type="date" name="purchase_date" value="{{ old('purchase_date', $vehicle->purchase_date?->format('Y-m-d')) }}" /></x-row>
                    <x-row :label="__('messages.vehicle_insurer')" name="insurer"><x-pick as="input" name="insurer" value="{{ old('insurer', $vehicle->insurer) }}" placeholder="{{ __('messages.optional') }}" /></x-row>
                    <x-row :label="__('messages.vehicle_insurance_due')" name="insurance_due"><x-pick as="input" type="date" name="insurance_due" value="{{ old('insurance_due', $vehicle->insurance_due?->format('Y-m-d')) }}" /></x-row>
                    <x-row :label="__('messages.notes')" name="notes"><x-pick as="input" name="notes" value="{{ old('notes', $vehicle->notes) }}" placeholder="{{ __('messages.optional') }}" /></x-row>
                </x-rows>
            </details>

            <x-rows>
                <x-row :label="__('messages.share_with_family')" switch><input type="hidden" name="is_shared" value="0"><input type="checkbox" name="is_shared" value="1" class="switch" @checked(old('is_shared', $vehicle->is_shared))></x-row>
                <x-row :label="__('messages.active')" switch><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="switch" @checked(old('is_active', $editing ? $vehicle->is_active : true))></x-row>
            </x-rows>
            <x-save-bar />
        </form>
    </div>
@endsection
