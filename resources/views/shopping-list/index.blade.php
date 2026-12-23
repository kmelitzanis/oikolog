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
     })" x-init="init()" class="max-w-5xl mx-auto">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ __('messages.shopping_lists') }}</h1>
        <div class="flex items-center gap-2">
        {{-- The catalogue lives behind the lists, not beside them in the menu. --}}
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300 text-sm font-semibold rounded-xl px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
            <span class="material-icons-round text-lg">inventory_2</span><span class="hidden sm:inline">{{ __('messages.bought_products') }}</span>
        </a>
        <button @click="openCreate()"
                class="inline-flex items-center gap-2 bg-amber-500 hover:bg-amber-600 text-slate-900 text-sm font-semibold rounded-xl px-4 py-2.5 shadow-sm transition">
            <span class="material-icons-round text-lg">add</span><span class="hidden sm:inline">{{ __('messages.new_list') }}</span>
        </button>
        </div>
    </div>

    {{-- Search --}}
    <div class="relative mb-5">
        <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg">search</span>
        <input type="text" x-model="searchQuery" @input.debounce.300="loadLists()"
               placeholder="{{ __('messages.search') }}…"
               class="w-full sm:w-72 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl pl-10 pr-4 py-2.5 text-sm outline-none focus:border-amber-500 dark:text-white transition">
    </div>

    {{-- Loading --}}
    <template x-if="loading">
        <div class="text-center py-16"><span class="material-icons-round animate-spin text-3xl text-gray-300">refresh</span></div>
    </template>

    {{-- Empty --}}
    <template x-if="!loading && lists.length === 0">
        <x-card flush class="px-6 py-16 text-center">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-linear-to-br from-amber-500 to-amber-400 flex items-center justify-center">
                <span class="material-icons-round text-white text-3xl">shopping_cart</span>
            </div>
            <p class="text-sm text-gray-400 dark:text-slate-500">{{ __('messages.no_lists') }}</p>
            <button @click="openCreate()" class="inline-flex items-center gap-2 mt-5 bg-amber-500 hover:bg-amber-600 text-slate-900 text-sm font-semibold rounded-xl px-5 py-2.5 transition">
                <span class="material-icons-round text-lg">add</span>{{ __('messages.new_list') }}
            </button>
        </x-card>
    </template>

    {{-- Grid --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <template x-for="list in lists" :key="list.id">
            <x-card flush class="group relative hover:border-amber-500 hover:shadow-lg transition-all duration-200">
                <a :href="'/shopping-lists/' + list.id" class="flex flex-col h-full p-5">
                    <div class="flex items-center gap-3 pr-20">
                        <span class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center"
                              :class="pendingOf(list) ? 'bg-linear-to-br from-amber-400 to-orange-500 text-slate-900' : 'bg-gray-100 dark:bg-slate-700/60 text-gray-400 dark:text-slate-500'">
                            <span class="material-icons-round">shopping_basket</span>
                        </span>
                        <div class="min-w-0">
                            <h3 class="font-bold text-gray-900 dark:text-white truncate" x-text="list.name"></h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400 truncate" x-show="list.description" x-text="list.description"></p>
                        </div>
                    </div>

                    {{-- The top of the list, as it is written. --}}
                    <div class="flex-1 sm:min-h-[7.5rem] my-4">
                        <ul class="space-y-2" x-show="list.preview.length">
                            <template x-for="(name, i) in previewOf(list)" :key="i">
                                <li class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-slate-200">
                                    <span class="w-4 h-4 shrink-0 rounded-full border-2 border-gray-300 dark:border-slate-600" aria-hidden="true"></span>
                                    <span class="truncate" x-text="name"></span>
                                </li>
                            </template>
                        </ul>
                        <p x-show="moreOf(list)" class="mt-2 pl-[1.625rem] text-xs font-semibold text-gray-500 dark:text-slate-400"
                           x-text="@js(__('messages.list_more')).replace(':count', moreOf(list))"></p>
                        <p x-show="!list.preview.length" class="text-sm text-gray-500 dark:text-slate-400" x-text="itemsLabel(list)"></p>
                    </div>

                    {{-- A shopping list is never "complete": items come back
                         every week, so it carries a plain count. --}}
                    <div class="flex items-center justify-between gap-3 pt-3.5 border-t border-gray-100 dark:border-slate-700/60 text-xs text-gray-500 dark:text-slate-400">
                        <span x-show="hasFamily" class="flex items-center gap-1.5 min-w-0">
                            <span class="material-icons-round text-base" x-text="list.is_shared ? 'group' : 'lock'"></span>
                            <span class="truncate" x-text="!list.is_shared ? @js(__('messages.list_private')) : (list.owned ? @js(__('messages.list_share')) : @js(__('messages.list_of')).replace(':name', list.owner_name))"></span>
                        </span>
                        <span x-show="pendingOf(list)" class="shrink-0 ml-auto px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-400 font-bold" x-text="itemsLabel(list)"></span>
                    </div>
                </a>

                {{-- Always there on a touch screen, which has no hover. --}}
                <div class="absolute top-5 right-3 h-11 flex items-center lg:opacity-0 lg:group-hover:opacity-100 focus-within:opacity-100 transition">
                    <button type="button" @click="openEdit(list)" title="{{ __('messages.edit') }}" aria-label="{{ __('messages.edit') }}"
                            class="w-9 h-10 rounded-lg text-gray-400 hover:text-amber-600 flex items-center justify-center transition">
                        <span class="material-icons-round text-lg">edit</span>
                    </button>
                    <button type="button" x-show="list.owned" @click="deleteList(list.id)" title="{{ __('messages.delete') }}" aria-label="{{ __('messages.delete') }}"
                            class="w-9 h-10 rounded-lg text-gray-400 hover:text-red-500 flex items-center justify-center transition">
                        <span class="material-icons-round text-lg">delete</span>
                    </button>
                </div>
            </x-card>
        </template>
    </div>

    {{-- Create/Edit modal --}}
    <div x-show="createModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
        <div class="absolute inset-0 bg-black/40" @click="createModalOpen = false"></div>
        <div class="relative w-full max-w-sm bg-white dark:bg-slate-800 rounded-3xl border border-gray-100 dark:border-slate-700 shadow-2xl p-6"
             x-transition:enter="transition duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-5" x-text="editingList?.id ? '{{ __('messages.edit') }}' : '{{ __('messages.new_list') }}'"></h3>
            <form @submit.prevent="saveList()" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">{{ __('messages.new_list') }} *</label>
                    <input type="text" x-model="form.name" required placeholder="{{ __('messages.new_list') }}"
                           class="w-full bg-gray-50 dark:bg-slate-700 dark:text-white border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 text-sm outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">{{ __('messages.description') }}</label>
                    <textarea x-model="form.description" rows="2"
                              class="w-full bg-gray-50 dark:bg-slate-700 dark:text-white border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 text-sm outline-none focus:border-amber-500 resize-none"></textarea>
                </div>
                <label x-show="'is_shared' in form" class="flex items-start gap-3 p-3 rounded-xl bg-gray-50 dark:bg-slate-700/60 cursor-pointer">
                    <input type="checkbox" x-model="form.is_shared" class="mt-0.5 w-4 h-4 accent-amber-500">
                    <span>
                        <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ __('messages.list_share') }}</span>
                        <span class="block text-xs text-gray-500 dark:text-slate-400" x-text="form.is_shared ? @js(__('messages.list_shared_on')) : @js(__('messages.list_shared_off'))"></span>
                    </span>
                </label>
                <div class="flex gap-3 pt-2">
                    <button type="submit" :disabled="saving" class="flex-1 bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-slate-900 font-semibold rounded-xl py-2.5 text-sm transition">
                        <span x-text="saving ? '…' : '{{ __('messages.save') }}'"></span>
                    </button>
                    <button type="button" @click="createModalOpen = false" class="px-5 bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300 font-semibold rounded-xl py-2.5 text-sm">{{ __('messages.cancel') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
