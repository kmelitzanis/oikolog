@extends('layouts.app')
@section('title', $expense ? __('messages.expense_edit') : __('messages.expense_add'))

@section('content')
    @php
        $editing = (bool) $expense;
        $today = now()->toDateString();
        $amount = old('amount', $expense?->amount);
        $current = old('category', $expense?->category ?? 'groceries');
        $selected = old('account_id', $expense?->account_id ?? auth()->user()->default_account_id);
        $bare = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500';
    @endphp

    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="$editing ? route('expenses.index', ['month' => $expense->spent_at->format('Y-m')]) : route('expenses.index')" :title="$editing ? __('messages.expense_edit') : __('messages.expense_add')">
            @if($editing)
                <x-slot:actions>
                    <form method="POST" action="{{ route('expenses.destroy', $expense) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $expense->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">
                        @csrf @method('DELETE')
                        <x-icon-btn tone="danger" icon="delete" type="submit" title="{{ __('messages.delete') }}" />
                    </form>
                </x-slot:actions>
            @endif
        </x-back-header>

        <form method="POST" action="{{ $editing ? route('expenses.update', $expense) : route('expenses.store') }}" class="space-y-3.5">
            @csrf
            @if($editing) @method('PUT') @endif

            <div class="rounded-3xl bg-white dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700">
                <label class="block px-[18px] pt-3 pb-2"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.how_much') }}</span>
                    <span class="flex items-baseline gap-2"><input name="amount" data-amount type="text" inputmode="decimal" required autocomplete="off" value="{{ is_numeric($amount) ? num($amount) : $amount }}" placeholder="{{ num(0) }}" class="{{ $bare }} text-[2.625rem] leading-[1.15] tracking-[-0.05em] tabular-nums"><span class="text-[1.75rem] text-gray-400 dark:text-slate-400">{{ currency_sign($expense?->currency_code ?? auth()->user()->currency_code) }}</span></span>
                    @error('amount')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
                <label class="block px-[18px] py-3"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.expense_what') }}</span>
                    <input name="name" required maxlength="160" value="{{ old('name', $expense?->name) }}" placeholder="{{ __('messages.expense_what_short_ph') }}" class="{{ $bare }} text-[1.3125rem] font-medium tracking-[-0.025em]">
                    @error('name')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror</label>
            </div>

            <fieldset>
                <legend class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.category') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach(\App\Models\Expense::CATEGORIES as $category => $icon)
                        <label class="cursor-pointer"><input type="radio" name="category" value="{{ $category }}" class="peer sr-only" @checked($current === $category)>
                            <span class="min-h-11 pl-3 pr-4 rounded-full bg-white dark:bg-slate-800 text-gray-900 dark:text-white text-[0.9375rem] font-medium flex items-center gap-2 transition peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500"><span class="material-icons-round text-xl" aria-hidden="true">{{ $icon }}</span>{{ __('messages.expense_category_' . $category) }}</span></label>
                    @endforeach
                </div>
                @error('category')<p class="text-[0.8125rem] text-red-700 dark:text-red-300 mt-1.5">{{ $message }}</p>@enderror
            </fieldset>

            <x-rows>
                @if($accounts->isNotEmpty())
                    <x-row :label="__('messages.from')" name="account_id"><x-pick name="account_id" required>
                        @foreach($accounts as $account)<option value="{{ $account->id }}" @selected((string) $selected === (string) $account->id)>{{ $account->name }}</option>@endforeach
                    </x-pick></x-row>
                @endif
                <x-row :label="__('messages.when')" name="spent_at"><x-pick as="input" type="date" name="spent_at" required max="{{ $today }}" value="{{ old('spent_at', $expense?->spent_at?->toDateString() ?? $today) }}" /></x-row>
                <x-row :label="__('messages.notes')" name="notes"><x-pick as="input" name="notes" maxlength="1000" value="{{ old('notes', $expense?->notes) }}" placeholder="{{ __('messages.optional') }}" /></x-row>
                @if(auth()->user()->family_id)
                    <x-row :label="__('messages.expense_share')" switch><input type="hidden" name="is_shared" value="0"><input type="checkbox" name="is_shared" value="1" class="switch" @checked(old('is_shared', $expense?->is_shared ?? true))></x-row>
                @endif
            </x-rows>
            <x-save-bar />
        </form>
    </div>
@endsection
