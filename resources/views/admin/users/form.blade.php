@extends('layouts.app')
@php
    $editing = isset($user);
    $title = $editing ? $user->name : __('messages.new_user');
    $self = $editing && $user->is(auth()->user());
@endphp
@section('title', $title)
@section('content')
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="route('admin.users.index')" :title="$title">
            @if($editing && ! $self && $user->email !== config('app.admin_email'))
                <x-slot:actions><form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="{{ __('messages.confirm_delete_user', ['name' => $user->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-icon-btn tone="danger" icon="delete" title="{{ __('messages.delete') }}" aria-label="{{ __('messages.delete') }}" /></form></x-slot:actions>
            @endif
        </x-back-header>
        <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="space-y-3.5">
            @csrf
            @if($editing) @method('PUT') @endif
            <x-rows>
                <x-row :label="__('messages.name')" name="name"><x-pick as="input" name="name" required maxlength="120" value="{{ old('name', $editing ? $user->name : '') }}" /></x-row>
                <x-row :label="__('messages.email')" name="email"><x-pick as="input" type="email" name="email" required value="{{ old('email', $editing ? $user->email : '') }}" /></x-row>
                <x-row :label="__('messages.currency')" name="currency_code"><x-pick name="currency_code">@foreach(['EUR','USD','GBP','CHF','CAD','AUD','JPY'] as $code)<option value="{{ $code }}" @selected(old('currency_code', $editing ? $user->currency_code : 'EUR') === $code)>{{ $code }} ({{ currency_sign($code) }})</option>@endforeach</x-pick></x-row>
                <x-row :label="__('messages.language')" name="locale"><x-pick name="locale">@foreach(['el' => 'Ελληνικά', 'en' => 'English'] as $code => $label)<option value="{{ $code }}" @selected(old('locale', $editing ? $user->locale : app()->getLocale()) === $code)>{{ $label }}</option>@endforeach</x-pick></x-row>
            </x-rows>
            <x-rows :title="$editing ? __('messages.new_password') : __('messages.password')">
                <x-row :label="__('messages.password')" name="password" :hint="$editing ? __('messages.password_keep_hint') : __('messages.password_min_hint')"><x-pick as="input" type="password" name="password" :required="! $editing" minlength="8" autocomplete="new-password" /></x-row>
                <x-row :label="__('messages.password_again')"><x-pick as="input" type="password" name="password_confirmation" :required="! $editing" autocomplete="new-password" /></x-row>
            </x-rows>
            <x-rows><x-row :label="__('messages.administrator')" :hint="$self ? __('messages.admin_self_hint') : __('messages.administrator_hint')" switch><input type="checkbox" name="is_admin" value="1" class="switch" @checked(old('is_admin', $editing && $user->is_admin)) @disabled($self)></x-row></x-rows>
            <x-save-bar />
        </form>
    </div>
@endsection
