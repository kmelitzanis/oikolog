@extends('layouts.app')
@section('title', isset($income) ? __('messages.edit_income') : __('messages.add_income'))

@section('content')
    @php
        $editing = isset($income);
        $amount = old('amount', $editing ? $income->amount : null);
        $accounts ??= collect();
        $bare = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500';
    @endphp

    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="$editing ? route('income.show', $income) : route('income.index')" :title="$editing ? $income->name : __('messages.add_income')">
            @if($editing)
                <x-slot:actions>
                    <form method="POST" action="{{ route('income.destroy', $income) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $income->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">
                        @csrf @method('DELETE')
                        <x-icon-btn tone="danger" icon="delete" type="submit" title="{{ __('messages.delete') }}" />
                    </form>
                </x-slot:actions>
            @endif
        </x-back-header>

        <form method="POST" action="{{ $editing ? route('income.update', $income) : route('income.store') }}" class="space-y-3.5"
              x-data="{ freq: @js(old('frequency', $editing ? $income->frequency : 'monthly')) }">
            @csrf
            @if($editing) @method('PUT') @endif

            <div class="rounded-3xl bg-white dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700">
                <label class="block px-[18px] pt-3 pb-2"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.how_much') }}</span>
                    <span class="flex items-baseline gap-2"><input name="amount" data-amount type="text" inputmode="decimal" required autocomplete="off" value="{{ is_numeric($amount) ? num($amount) : $amount }}" placeholder="{{ num(0) }}" class="{{ $bare }} text-[2.625rem] leading-[1.15] tracking-[-0.05em] tabular-nums"><span class="text-[1.75rem] text-gray-400 dark:text-slate-400">{{ currency_sign($editing ? $income->currency_code : auth()->user()->currency_code) }}</span></span>
                    @error('amount')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
                <label class="block px-[18px] py-3"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.income_name') }}</span>
                    <input name="name" required maxlength="120" value="{{ old('name', $editing ? $income->name : '') }}" placeholder="{{ __('messages.income_name_ph') }}" class="{{ $bare }} text-[1.3125rem] font-medium tracking-[-0.025em]">
                    @error('name')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
            </div>

            <fieldset>
                <legend class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.how_often') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach(['once','weekly','biweekly','monthly','quarterly','yearly'] as $val)
                        <label class="cursor-pointer"><input type="radio" name="frequency" value="{{ $val }}" x-model="freq" class="peer sr-only">
                            <span class="min-h-11 px-4 rounded-full bg-white dark:bg-slate-800 text-gray-900 dark:text-white text-[0.9375rem] font-medium flex items-center transition peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500">{{ __('messages.freq_' . $val) }}</span></label>
                    @endforeach
                </div>
                <p x-show="freq === 'once'" x-cloak class="mt-2 ml-1.5 text-sm text-gray-500 dark:text-slate-400">{{ __('messages.income_once_hint') }}</p>
            </fieldset>

            <x-rows>
                {{-- Without a wallet, marking the income as received moves no
                     balance, so say so rather than let it silently do nothing. --}}
                @if($accounts->isNotEmpty())
                    <x-row :label="__('messages.goes_into')" name="account_id"><x-pick name="account_id">
                        <option value="">{{ __('messages.no_deposit_account') }}</option>
                        @foreach($accounts as $acc)<option value="{{ $acc->id }}" @selected((string) old('account_id', $income->account_id ?? '') === (string) $acc->id)>{{ $acc->name }}</option>@endforeach
                    </x-pick></x-row>
                @else
                    <div class="px-[18px] py-3 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_accounts_for_income') }} <a href="{{ route('accounts.create') }}" class="font-medium text-gray-900 dark:text-white underline underline-offset-4">{{ __('messages.add_account') }}</a></div>
                @endif
                <div class="px-[18px] py-2">
                    <label class="flex items-center gap-3 min-h-[42px]"><span class="shrink-0 text-[0.9375rem] text-gray-500 dark:text-slate-400" x-text="freq === 'once' ? @js(__('messages.when')) : @js(__('messages.first_time'))">{{ __('messages.first_time') }}</span><span class="flex-1 min-w-0 flex justify-end"><x-pick as="input" type="date" name="start_date" required value="{{ old('start_date', $editing ? $income->start_date->format('Y-m-d') : now()->format('Y-m-d')) }}" /></span></label>
                    @error('start_date')<p class="text-[0.8125rem] text-red-700 dark:text-red-300 pb-1">{{ $message }}</p>@enderror
                </div>
                <x-row :label="__('messages.until')" name="end_date" x-show="freq !== 'once'" x-cloak><x-pick as="input" type="date" name="end_date" x-bind:disabled="freq === 'once'" value="{{ old('end_date', $editing ? $income->end_date?->format('Y-m-d') : '') }}" /></x-row>
                <x-row :label="__('messages.source')" name="source"><x-pick as="input" name="source" maxlength="80" list="source-suggestions" value="{{ old('source', $editing ? $income->source : '') }}" placeholder="{{ __('messages.source_ph') }}" /></x-row>
                <x-row :label="__('messages.notes')" name="notes"><x-pick as="input" name="notes" maxlength="5000" value="{{ old('notes', $editing ? $income->notes : '') }}" placeholder="{{ __('messages.optional') }}" /></x-row>
                @if($editing)
                    <x-row :label="__('messages.active')" :hint="__('messages.active_income_hint')" switch><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="switch" @checked(old('is_active', $income->is_active))></x-row>
                @endif
            </x-rows>
            <datalist id="source-suggestions">@foreach(['salary','freelance','rental','business','dividends','pension','side_income','other'] as $s)<option value="{{ __('messages.source_' . $s) }}"></option>@endforeach</datalist>
            <x-save-bar />
        </form>
    </div>
@endsection
