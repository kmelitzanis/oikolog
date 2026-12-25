@extends('layouts.app')
@php $editing = isset($category); $title = $editing ? $category->name : __('messages.new_category'); @endphp
@section('title', $title)
@section('content')
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="route('admin.categories.index')" :title="$title">
            @if($editing)
                <x-slot:actions><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $category->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-icon-btn tone="danger" icon="delete" title="{{ __('messages.delete') }}" aria-label="{{ __('messages.delete') }}" /></form></x-slot:actions>
            @endif
        </x-back-header>

        <form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="space-y-3.5" x-data="{ icon: @js(old('icon', $editing ? $category->icon : 'receipt')) }">
            @csrf
            @if($editing) @method('PUT') @endif
            <x-rows><x-row :label="__('messages.name')" name="name"><x-pick as="input" name="name" required maxlength="60" value="{{ old('name', $editing ? $category->name : '') }}" /></x-row></x-rows>

            <fieldset>
                <legend class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.icon') }}</legend>
                <div class="grid grid-cols-6 sm:grid-cols-8 gap-2">
                    @foreach(['receipt','bolt','water_drop','local_fire_department','wifi','smartphone','tv','home','apartment','credit_card','account_balance','savings','shield','directions_car','local_gas_station','directions_bus','school','child_care','medical_services','fitness_center','pets','shopping_cart','restaurant','flight','subscriptions','sports_esports','build','content_cut','card_giftcard','volunteer_activism','work','more_horiz'] as $i)
                        <button type="button" @click="icon = '{{ $i }}'" aria-label="{{ str_replace('_', ' ', $i) }}" :aria-pressed="icon === '{{ $i }}'" class="aspect-square min-h-11 rounded-full flex items-center justify-center" :class="icon === '{{ $i }}' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200'"><span class="material-icons-round" aria-hidden="true">{{ $i }}</span></button>
                    @endforeach
                </div>
            </fieldset>

            <x-rows>
                <x-row :label="__('messages.other_icon')" name="icon" :hint="__('messages.other_icon_hint')"><span class="flex items-center gap-2 min-w-0"><x-pick as="input" name="icon" x-model="icon" maxlength="60" autocapitalize="off" spellcheck="false" /><span class="material-icons-round shrink-0 text-gray-900 dark:text-white" aria-hidden="true" x-text="icon"></span></span></x-row>
                <x-row :label="__('messages.category_for_all')" switch><input type="checkbox" name="is_system" value="1" class="switch" @checked(old('is_system', $editing ? $category->is_system : true))></x-row>
            </x-rows>
            <x-save-bar />
        </form>
    </div>
@endsection
