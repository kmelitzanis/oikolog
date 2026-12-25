@extends('layouts.app')
@section('title', isset($account) ? __('messages.edit_account') : __('messages.add_account'))

{{--
    Wallet create / edit. The app ships none of its own: people name theirs
    (salary, savings, cash) and decide for each whether the family sees it.
--}}
@section('content')
    @php
        $editing = isset($account);
        $sign = currency_sign($editing ? $account->currency_code : auth()->user()->currency_code);
        $icons = ['account_balance','savings','payments','credit_card','wallet','account_balance_wallet','currency_exchange','real_estate_agent'];
        $opening = old('opening_balance', $editing ? $account->opening_balance : 0);
        $cycle = old('cycle_amount', $editing ? $account->cycle_amount : null);
        $bare = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500';
        $big = $bare . ' text-[2.25rem] leading-[1.2] tracking-[-0.05em] tabular-nums';
    @endphp

    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="$editing ? route('accounts.show', $account) : route('income.index')" :title="$editing ? $account->name : __('messages.add_account')">
            @if($editing)
                <x-slot:actions>
                    <form method="POST" action="{{ route('accounts.destroy', $account) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $account->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">
                        @csrf @method('DELETE')
                        <x-icon-btn tone="danger" icon="delete" type="submit" title="{{ __('messages.delete') }}" />
                    </form>
                </x-slot:actions>
            @endif
        </x-back-header>

        <form method="POST" action="{{ $editing ? route('accounts.update', $account) : route('accounts.store') }}" class="space-y-3.5"
              x-data="{ kind: @js(old('kind', $editing ? $account->kind : 'standard')) }">
            @csrf
            @if($editing) @method('PUT') @endif
            <input type="hidden" name="color_hex" value="{{ old('color_hex', $editing ? $account->color_hex : '#f59e0b') }}">

            {{-- The two kinds behave differently enough that the choice comes
                 before the money fields it decides between. --}}
            <fieldset class="grid grid-cols-2 gap-2">
                <legend class="sr-only">{{ __('messages.account_kind') }}</legend>
                @foreach(['standard' => 'savings', 'budget' => 'wallet'] as $k => $ic)
                    <label class="cursor-pointer min-w-0"><input type="radio" name="kind" value="{{ $k }}" x-model="kind" class="peer sr-only">
                        <span class="group h-full rounded-[24px] bg-white dark:bg-slate-800 text-gray-900 dark:text-white p-4 flex flex-col gap-1 transition peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500">
                            <span class="material-icons-round" aria-hidden="true">{{ $ic }}</span>
                            <span class="text-base font-medium mt-1">{{ __('messages.account_kind_' . $k) }}</span>
                            <span class="text-[0.8125rem] leading-snug opacity-75">{{ __('messages.account_kind_' . $k . '_short') }}</span>
                        </span></label>
                @endforeach
            </fieldset>

            <div class="rounded-3xl bg-white dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700">
                <label class="block px-[18px] py-3"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.account_name') }}</span>
                    <input name="name" required maxlength="120" value="{{ old('name', $editing ? $account->name : '') }}" placeholder="{{ __('messages.account_name_placeholder') }}" class="{{ $bare }} text-[1.3125rem] font-medium tracking-[-0.025em]">
                    @error('name')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
                <label class="block px-[18px] pt-3 pb-2" x-show="kind !== 'budget'" x-cloak><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.opening_balance') }}</span>
                    <span class="flex items-baseline gap-2"><input name="opening_balance" data-amount type="text" inputmode="text" autocomplete="off" value="{{ is_numeric($opening) ? num($opening) : $opening }}" class="{{ $big }}"><span class="text-2xl text-gray-400 dark:text-slate-400">{{ $sign }}</span></span>
                    <span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.opening_balance_hint') }}</span>
                    @error('opening_balance')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
                <label class="block px-[18px] pt-3 pb-2" x-show="kind === 'budget'" x-cloak><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.cycle_amount') }}</span>
                    <span class="flex items-baseline gap-2"><input name="cycle_amount" data-amount type="text" inputmode="decimal" autocomplete="off" x-bind:required="kind === 'budget'" value="{{ is_numeric($cycle) ? num($cycle) : $cycle }}" placeholder="{{ num(0) }}" class="{{ $big }}"><span class="text-2xl text-gray-400 dark:text-slate-400">{{ $sign }}</span></span>
                    <span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.cycle_amount_hint') }}</span>
                    @error('cycle_amount')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
                <x-row :label="__('messages.cycle_day')" name="cycle_day" :hint="__('messages.cycle_day_hint')" x-show="kind === 'budget'" x-cloak><x-pick as="input" type="number" inputmode="numeric" name="cycle_day" min="1" max="31" placeholder="25" x-bind:required="kind === 'budget'" value="{{ old('cycle_day', $editing ? $account->cycle_day : '') }}" /></x-row>
            </div>

            <fieldset>
                <legend class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.icon') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach($icons as $ic)
                        <label class="cursor-pointer"><input type="radio" name="icon" value="{{ $ic }}" class="peer sr-only" aria-label="{{ __('messages.icon') }} {{ $loop->iteration }}" @checked(old('icon', $editing ? $account->icon : 'account_balance') === $ic)>
                            <span class="w-12 h-12 rounded-full bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200 flex items-center justify-center transition peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500"><span class="material-icons-round" aria-hidden="true">{{ $ic }}</span></span></label>
                    @endforeach
                </div>
            </fieldset>

            <x-rows>
                <x-row :label="__('messages.notes')" name="notes"><x-pick as="input" name="notes" value="{{ old('notes', $editing ? $account->notes : '') }}" placeholder="{{ __('messages.optional') }}" /></x-row>
                @if(auth()->user()->family_id)
                    <x-row :label="__('messages.share_with_family')" :hint="__('messages.share_account_hint')" switch><input type="checkbox" name="is_shared" value="1" class="switch" @checked(old('is_shared', $editing ? $account->is_shared : false))></x-row>
                @endif
                @if($editing)
                    <x-row :label="__('messages.active')" :hint="__('messages.active_account_hint')" switch><input type="checkbox" name="is_active" value="1" class="switch" @checked(old('is_active', $account->is_active))></x-row>
                @endif
            </x-rows>
            <x-save-bar />
        </form>
    </div>
@endsection
