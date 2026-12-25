@extends('layouts.app')
@php $title = isset($translation) ? __('messages.edit_translation') : __('messages.new_translation'); @endphp
@section('title', $title)

@section('content')
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="route('translations.index')" :title="$title">
            @isset($translation)
                <x-slot:actions><form method="POST" action="{{ route('translations.destroy', $translation) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $translation->key]) }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-icon-btn tone="danger" icon="delete" title="{{ __('messages.delete') }}" aria-label="{{ __('messages.delete') }}" /></form></x-slot:actions>
            @endisset
        </x-back-header>
        <form method="POST" action="{{ isset($translation) ? route('translations.update', $translation) : route('translations.store') }}" class="space-y-3.5">
            @csrf
            @isset($translation) @method('PUT') @endisset
            <x-rows>
                <x-row :label="__('messages.language')" name="locale"><x-pick name="locale">@foreach(['el' => 'Ελληνικά', 'en' => 'English'] as $code => $label)<option value="{{ $code }}" @selected(old('locale', $translation->locale ?? app()->getLocale()) === $code)>{{ $label }}</option>@endforeach</x-pick></x-row>
                <x-row :label="__('messages.translation_group')" name="group"><x-pick as="input" name="group" required value="{{ old('group', $translation->group ?? 'messages') }}" /></x-row>
                <x-row :label="__('messages.translation_key')" name="key"><x-pick as="input" name="key" required placeholder="dashboard" autocapitalize="off" value="{{ old('key', $translation->key ?? '') }}" /></x-row>
            </x-rows>
            <x-card><x-field :label="__('messages.translation_value')" name="value"><x-input as="textarea" name="value" id="value" rows="4" required :invalid="$errors->has('value')">{{ old('value', $translation->value ?? '') }}</x-input></x-field></x-card>
            <x-save-bar />
        </form>
    </div>
@endsection
