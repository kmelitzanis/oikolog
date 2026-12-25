@extends('layouts.app')
@section('title', __('messages.family'))

@section('content')
    @php
        $me = auth()->user();
        $card = 'rounded-[30px] bg-white dark:bg-slate-800 p-5';
        $h2 = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $field = 'w-full h-14 px-[18px] rounded-full bg-gray-100 dark:bg-slate-800 border-0 outline-none focus:ring-2 focus:ring-amber-500 text-base text-gray-900 dark:text-white';
    @endphp

    <x-page-header :title="$family?->name ?? __('messages.family')" :subtitle="$family ? trans_choice('messages.member_count', $family->members->count(), ['count' => $family->members->count()]) : null" />

    @if(! $family)
        <x-card class="!rounded-[30px]">
            <x-empty-state icon="group_add" :title="__('messages.no_family')" :text="__('messages.no_family_hint')">
                <div class="flex gap-2 justify-center flex-wrap" x-data>
                    <x-btn type="button" icon="add" x-on:click="$dispatch('open-sheet', 'family-create')">{{ __('messages.create_family') }}</x-btn>
                    <x-btn type="button" variant="ghost" icon="link" x-on:click="$dispatch('open-sheet', 'family-join')">{{ __('messages.join_with_code') }}</x-btn>
                </div>
            </x-empty-state>
        </x-card>
        <x-sheet name="family-create" :title="__('messages.create_family')" :show="$errors->has('name')">
            <form method="POST" action="{{ route('family.create') }}" class="space-y-3.5">
                @csrf
                <label class="block"><span class="block text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.family_name') }}</span><input name="name" required class="{{ $field }}"></label>
                @error('name')<p class="text-sm text-red-700 dark:text-red-300 ml-1.5">{{ $message }}</p>@enderror
                <x-save-bar>{{ __('messages.create') }}</x-save-bar>
            </form>
        </x-sheet>
        <x-sheet name="family-join" :title="__('messages.join_with_code')" :show="$errors->has('invite_code')">
            <form method="POST" action="{{ route('family.join') }}" class="space-y-3.5">
                @csrf
                <label class="block"><span class="block text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.family_code') }}</span><input name="invite_code" required autocapitalize="characters" autocomplete="off" class="{{ $field }} uppercase tracking-[0.14em] font-medium"></label>
                @error('invite_code')<p class="text-sm text-red-700 dark:text-red-300 ml-1.5">{{ $message }}</p>@enderror
                <x-save-bar>{{ __('messages.join_family') }}</x-save-bar>
            </form>
        </x-sheet>
    @else
        <div class="grid lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-3 items-start">
            <div class="min-w-0 space-y-3">
                <section class="{{ $card }}">
                    <h2 class="{{ $h2 }} mb-1">{{ __('messages.members') }}</h2>
                    @foreach($family->members as $member)
                        @php $isOwner = $member->family_role === 'owner'; @endphp
                        <div class="flex items-center gap-3 min-h-[62px] py-1">
                            @include('partials.avatar', ['user' => $member, 'rounded' => 'rounded-full', 'size' => 'w-[42px] h-[42px]'])
                            <div class="flex-1 min-w-0">
                                <div class="text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $member->name }}@if($member->id === $me->id) <span class="font-normal text-gray-500 dark:text-slate-400">({{ __('messages.you') }})</span>@endif</div>
                                <div class="text-sm text-gray-500 dark:text-slate-400 truncate">{{ $isOwner ? __('messages.owner') . ' · ' : '' }}{{ $member->email }}</div>
                            </div>
                            @if($me->isFamilyOwner() && $member->id !== $me->id)
                                <form method="POST" action="{{ route('family.transfer', $member) }}" data-confirm="{{ __('messages.transfer_to_member', ['name' => $member->name]) }}" data-confirm-ok="{{ __('messages.transfer') }}">
                                    @csrf
                                    <x-icon-btn icon="vpn_key" class="!w-11 !h-11" title="{{ __('messages.make_owner') }}" aria-label="{{ __('messages.make_owner') }}: {{ $member->name }}" />
                                </form>
                                <form method="POST" action="{{ route('family.remove', $member) }}" data-confirm="{{ __('messages.remove_member') }}: {{ $member->name }}" data-confirm-ok="{{ __('messages.remove') }}">
                                    @csrf @method('DELETE')
                                    <x-icon-btn tone="danger" icon="person_remove" class="!w-11 !h-11" title="{{ __('messages.remove_member') }}" aria-label="{{ __('messages.remove_member') }}: {{ $member->name }}" />
                                </form>
                            @endif
                        </div>
                    @endforeach
                </section>

                <section class="{{ $card }}">
                    <h2 class="{{ $h2 }} mb-1">{{ __('messages.recent_activity') }}</h2>
                    @forelse($activity as $entry)
                        @php $isPaid = $entry['type'] === 'paid'; @endphp
                        <div class="flex items-center gap-3 min-h-[58px]">
                            <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 flex items-center justify-center {{ $isPaid ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-700 dark:text-slate-200' }}" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $isPaid ? 'check' : 'add' }}</span></span>
                            <div class="flex-1 min-w-0"><div class="text-base text-gray-900 dark:text-white leading-snug">{{ __($isPaid ? 'messages.activity_paid' : 'messages.activity_added', ['actor' => $entry['actor'] ?? '']) }} <span class="font-medium">{{ $entry['subject'] }}</span></div><div class="text-sm text-gray-500 dark:text-slate-400">{{ $entry['at']->diffForHumans() }}</div></div>
                        </div>
                    @empty
                        <p class="py-2 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_activity') }}</p>
                    @endforelse
                </section>
            </div>

            <div class="min-w-0 space-y-3">
                <section x-data="{ copied: false }" class="rounded-[30px] bg-amber-500 text-slate-900 p-5">
                    <div class="text-[0.9375rem]">{{ __('messages.invite_code') }}</div>
                    <div class="text-[2.25rem] leading-tight tracking-[0.08em] break-all select-all">{{ $family->invite_code }}</div>
                    <div class="grid grid-cols-2 gap-2 mt-4">
                        <button type="button" @click="navigator.clipboard.writeText(@js($family->invite_code)); copied = true; setTimeout(() => copied = false, 1600)" class="min-h-14 rounded-full bg-slate-900 text-white font-semibold" x-text="copied ? @js(__('messages.copied')) : @js(__('messages.copy'))">{{ __('messages.copy') }}</button>
                        <form method="POST" action="{{ route('family.regenerate') }}" data-inplace>@csrf<button type="submit" class="w-full min-h-14 px-3 rounded-full bg-white text-slate-900 font-semibold">{{ __('messages.regenerate_code') }}</button></form>
                    </div>
                </section>

                <section class="{{ $card }}">
                    <h2 class="{{ $h2 }} mb-1">{{ __('messages.shared_bills') }}</h2>
                    @forelse($sharedBills as $bill)
                        <a href="{{ route('bills.show', $bill) }}" class="flex items-center justify-between gap-3 min-h-12 text-base"><span class="text-gray-900 dark:text-white truncate">{{ $bill->name }}</span><span class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">{{ money($bill->amount, $bill->currency_code ?? $me->currency_code) }}</span></a>
                    @empty
                        <p class="py-2 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_shared_bills') }}</p>
                    @endforelse
                </section>

                @unless($me->isFamilyOwner())
                    <form method="POST" action="{{ route('family.leave') }}" data-confirm="{{ __('messages.leave_family') }};" data-confirm-ok="{{ __('messages.leave_short') }}">@csrf @method('DELETE')<x-btn variant="danger" size="lg" block>{{ __('messages.leave_family') }}</x-btn></form>
                @endunless
            </div>
        </div>
    @endif
@endsection
