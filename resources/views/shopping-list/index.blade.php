@extends('layouts.app')
@section('title', __('messages.shopping_lists'))

@section('content')
<div x-data="shoppingListsApp({
        pending: @js(__('messages.left_to_buy')),
        nothing: @js(__('messages.nothing_to_buy')),
        empty:   @js(__('messages.no_items')),
        confirm: @js(__('messages.list_delete_confirm')),
        hasFamily: @js((bool) auth()->user()->family_id),
        failed:  @js(__('messages.list_failed')),
     })" x-init="init()">

    <x-page-header :title="__('messages.nav_lists')">
        <x-slot:actions>
            {{-- The catalogue lives behind the lists, not beside them in the menu. --}}
            <x-btn variant="outline" :href="route('products.index')" icon="inventory_2" class="whitespace-nowrap">{{ __('messages.products_short') }}</x-btn>
            <x-btn type="button" icon="add" class="whitespace-nowrap" @click="openCreate()">{{ __('messages.new_list') }}</x-btn>
        </x-slot:actions>
    </x-page-header>

    <label x-show="lists.length > 6 || searchQuery" x-cloak class="flex items-center gap-2.5 h-12 px-[18px] mb-3 sm:w-80 rounded-full bg-white dark:bg-slate-800 focus-within:ring-2 focus-within:ring-amber-500">
        <span class="material-icons-round text-xl text-gray-500 dark:text-slate-400" aria-hidden="true">search</span>
        <input type="search" x-model="searchQuery" @input.debounce.300="loadLists()" aria-label="{{ __('messages.search') }}" placeholder="{{ __('messages.search') }}" class="flex-1 min-w-0 bg-transparent border-0 outline-none text-base sm:text-[0.9375rem] text-gray-900 dark:text-white">
    </label>

    <template x-if="loading && ! lists.length">
        <div class="text-center py-16"><span class="material-icons-round animate-spin text-3xl text-gray-400" aria-hidden="true">refresh</span></div>
    </template>

    <template x-if="! loading && lists.length === 0">
        <div class="rounded-[30px] bg-white dark:bg-slate-800">
            <x-empty-state icon="shopping_cart" :title="__('messages.no_lists')">
                <x-btn type="button" icon="add" @click="openCreate()">{{ __('messages.new_list') }}</x-btn>
            </x-empty-state>
        </div>
    </template>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <template x-for="list in lists" :key="list.id">
            <article class="relative min-w-0 rounded-[30px] bg-white dark:bg-slate-800">
                <a :href="'/shopping-lists/' + list.id" class="flex flex-col h-full min-w-0 pl-[22px] pr-5 pt-4 pb-5 rounded-[30px]">
                    <span class="flex flex-col justify-center min-h-11 pr-12">
                        <span class="text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white truncate" x-text="list.name"></span>
                        <span class="flex items-center gap-1.5 text-sm text-gray-500 dark:text-slate-400 min-w-0">
                            <span x-show="hasFamily" class="material-icons-round !text-[18px]" x-text="list.is_shared ? 'group' : 'lock'" :title="! list.is_shared ? @js(__('messages.list_private')) : (list.owned ? @js(__('messages.list_share')) : @js(__('messages.list_of')).replace(':name', list.owner_name))"></span>
                            <span class="truncate" x-text="itemsLabel(list)"></span>
                        </span>
                    </span>
                    <span x-show="list.preview.length" class="mt-3 pt-3 border-t border-gray-100 dark:border-slate-700 text-[0.9375rem] leading-normal text-gray-700 dark:text-slate-300 line-clamp-3 break-words" x-text="list.preview.join(', ') + (pendingOf(list) > list.preview.length ? ' ' + @js(__('messages.and_more')).replace(':count', pendingOf(list) - list.preview.length) : '')"></span>
                </a>
                <button type="button" @click="openEdit(list)" :aria-label="@js(__('messages.edit')) + ': ' + list.name" class="absolute top-4 right-4 w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center"><span class="material-icons-round text-xl" aria-hidden="true">more_horiz</span></button>
            </article>
        </template>
    </div>

    <x-sheet name="list-form">
        <div class="flex items-center justify-between gap-3">
            <h2 class="pl-1 text-[1.5625rem] leading-tight font-medium tracking-[-0.035em] text-gray-900 dark:text-white" x-text="editingList?.id ? @js(__('messages.edit_list')) : @js(__('messages.new_list'))"></h2>
            <button type="button" @click="$dispatch('close-sheets')" aria-label="{{ __('messages.close') }}" class="shrink-0 w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center"><span class="material-icons-round text-xl" aria-hidden="true">close</span></button>
        </div>
        <form @submit.prevent="saveList()" class="space-y-3.5">
            <x-rows>
                <label class="block px-[18px] py-3"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.name') }}</span>
                    <input type="text" x-model="form.name" required maxlength="255" placeholder="{{ __('messages.list_name_ph') }}" class="w-full bg-transparent border-0 outline-none text-[1.3125rem] font-medium tracking-[-0.025em] text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500"></label>
                <x-row :label="__('messages.notes')"><x-pick as="input" x-model="form.description" placeholder="{{ __('messages.optional') }}" /></x-row>
                <div x-show="'is_shared' in form"><x-row :label="__('messages.list_share')" switch><input type="checkbox" x-model="form.is_shared" class="switch"></x-row></div>
            </x-rows>
            <button type="submit" :disabled="saving" class="w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 text-[1.0625rem] font-semibold">{{ __('messages.save') }}</button>
            <button type="button" x-show="editingList?.owned" @click="deleteList(editingList.id)" class="w-full min-h-11 rounded-full text-[0.9375rem] font-medium text-red-700 dark:text-red-300">{{ __('messages.list_delete') }}</button>
        </form>
    </x-sheet>
</div>
@endsection
