@extends('layouts.app')
@section('title', isset($bill) ? __('messages.edit_bill') : __('messages.add_new_bill'))

@section('content')
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="isset($bill) ? route('bills.show', $bill) : route('bills.index')"
                       :title="isset($bill) ? $bill->name : __('messages.add_new_bill')">
            @isset($bill)
                <x-slot:actions>
                    <form method="POST" action="{{ route('bills.destroy', $bill) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $bill->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">
                        @csrf @method('DELETE')
                        <x-icon-btn tone="danger" icon="delete" type="submit" title="{{ __('messages.delete') }}" />
                    </form>
                </x-slot:actions>
            @endisset
        </x-back-header>
        @include('bills._form')
    </div>
@endsection
