@extends('layouts.app')
@section('title', $list->name)

{{--
    One shopping list. Writing something down is a word or a tap; barcode,
    price, aisle and the rest are filled in later, from the item's drawer.
--}}

@php
    $config = [
        'list' => $list->only('id', 'name', 'is_shared'),
        'me' => $me->id,
        'people' => $people,
        // Others can only be editing along when there are others.
        'together' => $people->count() > 1,
        'home' => route('shopping-list.index'),
        'items' => $items,
        'memory' => $memory,
        'aisles' => \App\Support\Aisles::options(),
        'units' => \App\Support\Units::options(),
        'barcodeSkips' => $barcodeSkips,
        'currency' => auth()->user()->currency_code ?: 'EUR',
        'text' => [
            'alreadyThere' => __('messages.list_already_there'),
            'addedMany' => __('messages.list_added_many'),
            'sharedOn' => __('messages.list_shared_on'),
            'sharedOff' => __('messages.list_shared_off'),
            'gone' => __('messages.list_gone'),
            'due' => __('messages.list_due'),
            'failed' => __('messages.list_failed'),
            'clearConfirm' => __('messages.list_clear_confirm'),
            'barcodeSaved' => __('messages.list_barcode_saved'),
            'barcodeSavedUnknown' => __('messages.list_barcode_saved_unknown'),
            'nameBarcode' => __('messages.list_name_barcode'),
            'placeholder' => __('messages.list_quick_ph'),
            'missing' => __('messages.list_missing_title'),
            'barcodeSkipped' => __('messages.list_skipped'),
        ],
    ];
    $card = 'bg-white dark:bg-slate-800 border border-gray-100 dark:border-slate-700 rounded-[24px]';
    $input = 'w-full bg-gray-50 dark:bg-slate-900 dark:text-white border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-base sm:text-sm outline-none focus:border-amber-500 transition';
    $label = 'block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1.5';
@endphp

@section('content')
<div x-data="shoppingListApp({{ Illuminate\Support\Js::from($config) }})">

    {{-- ── The lists ──────────────────────────────────────────────────── --}}
    <nav class="flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden pb-1 mb-4 -mx-4 px-4 sm:mx-0 sm:px-0" aria-label="{{ __('messages.shopping_lists') }}">
        @foreach($lists as $l)
            <a href="{{ route('shopping-list.show', $l) }}" @if($l->id === $list->id) aria-current="page" @endif
               class="shrink-0 h-10 px-4 rounded-full border text-sm font-semibold inline-flex items-center gap-2 transition
                      {{ $l->id === $list->id
                          ? 'bg-amber-500 border-amber-500 text-slate-900'
                          : 'bg-white dark:bg-slate-800 border-gray-100 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:border-amber-500' }}">
                @if($l->is_shared && $me->family_id)
                    <span class="material-icons-round text-base -mr-0.5 opacity-60" title="{{ __('messages.list_share') }}">group</span>
                @endif
                <span class="max-w-[12rem] truncate">{{ $l->name }}</span>
                @if($l->id !== $list->id && $l->pending_items_count)
                    <span class="text-xs text-gray-400 dark:text-slate-500">{{ $l->pending_items_count }}</span>
                @endif
            </a>
        @endforeach
        <a href="{{ route('shopping-list.index') }}" title="{{ __('messages.shopping_lists') }}" aria-label="{{ __('messages.shopping_lists') }}"
           class="shrink-0 w-10 h-10 rounded-full border border-dashed border-gray-300 dark:border-slate-600 text-gray-500 dark:text-slate-400 hover:text-amber-600 hover:border-amber-500 flex items-center justify-center transition">
            <span class="material-icons-round text-lg">add</span>
        </a>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">
        <div class="min-w-0 space-y-4">

            {{-- ── Header ─────────────────────────────────────────────── --}}
            <header class="relative overflow-hidden rounded-[24px] bg-linear-to-br from-amber-400 to-orange-500 text-slate-900 p-4 sm:p-5">
                <span class="material-icons-round absolute -right-5 -bottom-9 text-[9.5rem] text-white/15 pointer-events-none select-none" aria-hidden="true">shopping_basket</span>
                <div class="relative flex items-center gap-2 sm:gap-4">
                    {{-- How far along this trip is. --}}
                    <div class="relative w-[52px] h-[52px] sm:w-[62px] sm:h-[62px] mr-1.5 sm:mr-0 shrink-0">
                        <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90" aria-hidden="true">
                            <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-opacity=".18" stroke-width="3.5"/>
                            <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"
                                    pathLength="100" stroke-dasharray="100" x-show="progress > 0" class="transition-[stroke-dashoffset] duration-500"
                                    :stroke-dashoffset="100 - progress * 100"/>
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center font-extrabold"
                              x-text="cartCount && !pendingCount ? '🎉' : pendingCount"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h1 class="text-lg sm:text-2xl leading-tight font-extrabold line-clamp-2 break-words">{{ $list->name }}</h1>
                        <p class="text-sm font-medium text-slate-900/75 flex flex-wrap gap-x-3">
                            <span x-show="pendingCount" x-text="pendingCount + ' {{ __('messages.left_to_buy') }}'"></span>
                            <span x-show="!pendingCount && cartCount" x-cloak>{{ __('messages.list_all_done') }}</span>
                            <span x-show="!pendingCount && !cartCount" x-cloak>{{ __('messages.nothing_to_buy') }}</span>
                            <span x-show="estimate > 0" x-cloak class="whitespace-nowrap">
                                {{ __('messages.list_estimate') }} <b x-text="money(estimate)"></b>
                            </span>
                            @unless($list->isOwnedBy($me))
                                <span>{{ __('messages.list_of', ['name' => $list->user?->name]) }}</span>
                            @endunless
                        </p>
                    </div>
                    @if($me->family_id && $list->isOwnedBy($me))
                        <button type="button" @click="toggleShared()" :aria-pressed="list.is_shared"
                                :title="list.is_shared ? text.sharedOn : text.sharedOff" aria-label="{{ __('messages.list_share') }}"
                                class="shrink-0 w-10 h-11 sm:w-11 rounded-2xl bg-white/25 hover:bg-white/40 flex items-center justify-center transition">
                            <span class="material-icons-round" x-text="list.is_shared ? 'group' : 'lock'"></span>
                        </button>
                    @endif
                    <button type="button" @click="searchOpen = !searchOpen; search = ''; searchOpen && $nextTick(() => $refs.search.focus())"
                            x-show="items.length > 8" :aria-expanded="searchOpen" aria-label="{{ __('messages.search') }}"
                            class="shrink-0 w-10 h-11 sm:w-11 rounded-2xl bg-white/25 hover:bg-white/40 flex items-center justify-center transition">
                        <span class="material-icons-round" x-text="searchOpen ? 'close' : 'search'">search</span>
                    </button>
                </div>
                <input x-ref="search" x-show="searchOpen" x-cloak x-model="search" type="search" placeholder="{{ __('messages.search_items') }}"
                       aria-label="{{ __('messages.search_items') }}"
                       class="relative mt-4 w-full rounded-xl bg-white/90 text-slate-900 placeholder:text-slate-500 px-4 py-2.5 text-base sm:text-sm outline-none focus:ring-2 focus:ring-slate-900/50">
            </header>

            {{-- ── Quick add ──────────────────────────────────────────── --}}
            <div class="{{ $card }} p-3 relative z-20">
                <form @submit.prevent="add()" @click.outside="dismissSuggestions()" class="relative">
                    <div class="flex items-center gap-2 rounded-2xl border-2 border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-900 p-1.5 focus-within:border-amber-500 transition">
                        {{-- 16px on phones, or iOS zooms the page on focus. --}}
                        <input x-ref="entry" type="text" x-model="entry" autocomplete="off" enterkeyhint="done" maxlength="2000"
                               :placeholder="pendingBarcode ? text.nameBarcode.replace(':code', pendingBarcode) : text.placeholder"
                               aria-label="{{ __('messages.list_quick_title') }}"
                               @input="suggest()" @keydown.arrow-down.prevent="moveSuggestion(1)" @keydown.arrow-up.prevent="moveSuggestion(-1)"
                               @keydown.escape="dismissSuggestions(); pendingBarcode = null"
                               class="flex-1 min-w-0 bg-transparent border-0 outline-none px-2.5 py-2 text-base text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500">
                        <button type="button" @click="scan()" x-show="hasCamera" title="{{ __('messages.barcode_scan_camera') }}" aria-label="{{ __('messages.barcode_scan_camera') }}"
                                class="shrink-0 w-11 h-11 rounded-xl text-gray-500 dark:text-slate-400 hover:bg-gray-200/60 dark:hover:bg-slate-700 flex items-center justify-center transition">
                            <span class="material-icons-round">qr_code_scanner</span>
                        </button>
                        <button type="submit" aria-label="{{ __('messages.add') }}"
                                class="shrink-0 w-11 h-11 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-900 flex items-center justify-center transition active:scale-95">
                            <span class="material-icons-round" :class="busy && 'animate-spin'" x-text="busy ? 'refresh' : 'add'">add</span>
                        </button>
                    </div>

                    <div x-show="suggestions.length" x-cloak
                         class="absolute inset-x-0 top-full mt-2 z-30 {{ $card }} !rounded-2xl shadow-2xl overflow-hidden">
                        <template x-for="(p, i) in suggestions" :key="p.id">
                            <button type="button" @click="addSuggestion(p)" @mouseenter="suggestionIndex = i"
                                    class="w-full flex items-center gap-3 px-3 py-2 text-left transition"
                                    :class="suggestionIndex === i && 'bg-amber-50 dark:bg-amber-500/10'">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="p.name"></span>
                                    <span class="block text-xs text-gray-500 dark:text-slate-400 truncate"
                                          x-text="[p.brand, p.full_name !== p.name ? p.full_name : null].filter(Boolean).join(' · ')"></span>
                                </span>
                                <span class="material-icons-round text-gray-300 dark:text-slate-600">add_circle</span>
                            </button>
                        </template>
                    </div>
                </form>
                <p class="hidden sm:block px-2 pt-2 text-xs text-gray-500 dark:text-slate-400">{{ __('messages.list_quick_hint') }}</p>

                {{-- The full panel stands beside on wide screens; here it opens as a sheet. --}}
                <div class="lg:hidden pt-3">
                    <button type="button" @click="panelOpen = true" aria-haspopup="dialog"
                            class="w-full h-12 px-4 rounded-2xl bg-amber-500/15 text-amber-700 dark:text-amber-400 text-sm font-bold flex items-center gap-2.5 active:scale-[.98] transition">
                        <span class="material-icons-round text-xl">bolt</span>{{ __('messages.list_quick_title') }}
                        <span class="material-icons-round text-xl ml-auto">expand_less</span>
                    </button>
                    <div x-show="chips.length" class="flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden pt-2.5 -mx-3 px-3">
                        <template x-for="c in chips" :key="c.key">
                            <button type="button" @click="choose(c)"
                                    class="shrink-0 h-10 pl-2.5 pr-3.5 rounded-full border border-gray-200 dark:border-slate-700 text-sm font-medium text-gray-700 dark:text-slate-200 inline-flex items-center gap-1 active:scale-95 transition">
                                <span class="material-icons-round text-lg text-gray-400 dark:text-slate-500" aria-hidden="true">add</span><span class="max-w-[9rem] truncate" x-text="c.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ── To buy, by aisle ───────────────────────────────────── --}}
            <div x-show="!pendingCount && !search" x-cloak class="{{ $card }} px-6 py-12 text-center">
                <div class="text-5xl mb-3" aria-hidden="true" x-text="cartCount ? '🎉' : '🛒'"></div>
                <p class="font-bold text-gray-900 dark:text-white"
                   x-text="cartCount ? @js(__('messages.list_all_done')) : (items.length ? @js(__('messages.nothing_to_buy')) : @js(__('messages.list_empty_title')))"></p>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">{{ __('messages.list_empty_hint') }}</p>
            </div>

            <div x-show="groups.length" class="{{ $card }} overflow-hidden divide-y divide-gray-100 dark:divide-slate-700/60">
            <template x-for="group in groups" :key="group.key">
                <section class="pb-1.5">
                    <h2 class="flex items-center gap-2 px-4 pt-3 pb-0.5 text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-slate-400">
                        <span class="text-base" x-text="group.emoji" aria-hidden="true"></span>
                        <span x-text="group.label"></span>
                        <span class="ml-auto font-semibold text-gray-400 dark:text-slate-500" x-text="group.items.length"></span>
                    </h2>
                    <template x-for="item in group.items" :key="item.id">
                        <div class="group flex items-center gap-1 pr-2 transition-colors duration-700 hover:bg-gray-50 dark:hover:bg-slate-700/30"
                             :class="item.fresh && 'bg-amber-50 dark:bg-amber-500/10'">
                            {{-- The whole 48px square is the tick, for a thumb in a shop. --}}
                            <button type="button" @click="toggle(item)" role="checkbox" aria-checked="false" :aria-label="item.name"
                                    class="shrink-0 w-12 h-14 flex items-center justify-center group/tick">
                                <span class="w-6 h-6 rounded-full border-2 border-gray-300 dark:border-slate-500 group-hover/tick:border-emerald-500 group-hover/tick:bg-emerald-500/15 transition"></span>
                            </button>
                            <button type="button" @click="edit(item)" class="flex-1 min-w-0 flex items-center gap-3 py-2 text-left">
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-2">
                                        <span class="font-semibold text-[0.95rem] leading-snug text-gray-900 dark:text-white line-clamp-2 break-words" x-text="item.name"></span>
                                        <span x-show="grade(item)" class="shrink-0 w-[18px] h-[18px] rounded text-[0.62rem] font-extrabold uppercase inline-flex items-center justify-center"
                                              :class="gradeClass(item)" x-text="grade(item)" title="{{ __('messages.nutri_score') }}"></span>
                                    </span>
                                    <span class="block text-xs text-gray-500 dark:text-slate-400 truncate" x-show="subline(item)" x-text="subline(item)"></span>
                                </span>
                            </button>
                            <button type="button" x-show="lacksBarcode(item)" @click="hasCamera ? scan(item) : edit(item)"
                                    title="{{ __('messages.list_scan_this') }}" aria-label="{{ __('messages.list_scan_this') }}"
                                    class="hidden sm:flex shrink-0 w-10 h-10 rounded-xl items-center justify-center text-gray-300 dark:text-slate-600 hover:text-amber-600 dark:hover:text-amber-400 transition">
                                <span class="material-icons-round text-xl">qr_code_scanner</span>
                            </button>
                            <div class="shrink-0 flex items-center rounded-xl bg-gray-50 dark:bg-slate-900/60">
                                <button type="button" @click="step(item, -1)" aria-label="−" class="w-8 sm:w-9 h-10 text-lg text-gray-500 dark:text-slate-400 hover:text-amber-600">−</button>
                                <span class="min-w-[2.6rem] sm:min-w-[3.2rem] text-center text-xs font-bold text-gray-700 dark:text-slate-200" x-text="amount(item)"></span>
                                <button type="button" @click="step(item, 1)" aria-label="+" class="w-8 sm:w-9 h-10 text-lg text-gray-500 dark:text-slate-400 hover:text-amber-600">+</button>
                            </div>
                        </div>
                    </template>
                </section>
            </template>
            </div>

            {{-- ── Bought ─────────────────────────────────────────────── --}}
            @foreach(['inCart' => 'list_in_cart', 'older' => 'list_bought_before'] as $set => $title)
                <section x-show="{{ $set }}.length" x-cloak class="{{ $card }} overflow-hidden">
                    @if($set === 'older')
                        <div class="flex items-center">
                            <button type="button" @click="showOlder = !showOlder" :aria-expanded="showOlder || !!search"
                                    class="flex-1 flex items-center gap-2 px-4 py-3.5 text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-slate-400">
                                <span class="material-icons-round text-lg text-gray-400">history</span>
                                {{ __('messages.' . $title) }}
                                <span class="font-semibold text-gray-400 dark:text-slate-500" x-text="older.length"></span>
                                <span class="material-icons-round text-lg text-gray-400 transition" :class="showOlder && 'rotate-180'">expand_more</span>
                            </button>
                        </div>
                    @else
                        <h2 class="flex items-center gap-2 px-4 pt-3.5 pb-1.5 text-xs font-bold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">
                            <span class="material-icons-round text-lg">shopping_cart_checkout</span>
                            {{ __('messages.' . $title) }}
                            <span class="ml-auto" x-text="inCart.length"></span>
                        </h2>
                    @endif
                    <div @if($set === 'older') x-show="showOlder || search" @endif class="pb-2">
                        <template x-for="item in {{ $set }}" :key="item.id">
                            <div class="flex items-center gap-1 pr-2">
                                <button type="button" @click="toggle(item)" role="checkbox" aria-checked="true" :aria-label="item.name"
                                        class="shrink-0 w-12 h-12 flex items-center justify-center">
                                    <span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center">
                                        <span class="material-icons-round text-base">check</span>
                                    </span>
                                </button>
                                <button type="button" @click="edit(item)" class="flex-1 min-w-0 flex items-center gap-3 py-1.5 text-left opacity-70">
                                    <span class="min-w-0 flex-1 truncate text-sm font-medium text-gray-500 dark:text-slate-400 line-through" x-text="item.name"></span>
                                    <span class="text-xs text-gray-500 dark:text-slate-400 truncate max-w-[6rem]" x-show="who(item)" x-text="who(item)"></span>
                                    <span class="text-xs text-gray-500 dark:text-slate-400" x-text="amount(item)"></span>
                                </button>
                                <button type="button" @click="remove(item)" aria-label="{{ __('messages.delete') }}"
                                        class="shrink-0 w-10 h-10 text-gray-300 dark:text-slate-600 hover:text-red-500 flex items-center justify-center transition">
                                    <span class="material-icons-round text-lg">close</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </section>
            @endforeach
            <button type="button" x-show="items.some(i => i.checked)" x-cloak @click="clearBought()"
                    class="mx-auto flex items-center gap-1.5 px-4 h-10 rounded-xl text-sm font-medium text-gray-500 dark:text-slate-400 hover:text-red-500 transition">
                <span class="material-icons-round text-lg">cleaning_services</span>{{ __('messages.list_clear_bought') }}
            </button>
        </div>

        {{-- ── Memory: beside the list, or a sheet on a phone ─────────── --}}
        <div x-show="panelOpen" x-cloak x-transition.opacity @click="panelOpen = false" class="lg:hidden fixed inset-0 z-50 bg-black/50"></div>
        <aside :class="!panelOpen && 'max-lg:translate-y-full max-lg:invisible'" @keydown.escape.window="panelOpen = false"
               class="space-y-4 lg:sticky lg:top-8 max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-50 max-lg:transition-all max-lg:duration-200">
            <div class="{{ $card }} max-lg:rounded-b-none flex flex-col max-h-[80dvh] lg:max-h-[calc(100dvh-13rem)]">
                <div class="flex items-center justify-between px-5 pt-4">
                    <h2 class="font-bold text-gray-900 dark:text-white">{{ __('messages.list_quick_title') }}</h2>
                    <button type="button" @click="panelOpen = false" aria-label="{{ __('messages.close') }}" class="lg:hidden w-10 h-10 -mr-2 text-gray-400 flex items-center justify-center">
                        <span class="material-icons-round">close</span>
                    </button>
                </div>
                <div class="flex gap-1 mx-4 mt-3 p-1 rounded-xl bg-gray-100 dark:bg-slate-900">
                    @foreach(['popular', 'recent'] as $t)
                        <button type="button" @click="tab = '{{ $t }}'" :aria-pressed="tab === '{{ $t }}'"
                                class="flex-1 px-2 py-2 rounded-lg text-xs font-semibold transition"
                                :class="tab === '{{ $t }}' ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-slate-400'">{{ __('messages.list_' . $t) }}</button>
                    @endforeach
                </div>
                <div class="overflow-y-auto overscroll-contain p-2 mt-1 max-lg:pb-[calc(1rem+env(safe-area-inset-bottom))]">
                    <template x-for="section in choices" :key="section.key">
                    <div>
                    <h3 x-show="section.title" x-text="section.title" class="px-3 pt-2 pb-1 text-xs font-bold text-amber-700 dark:text-amber-400"></h3>
                    <template x-for="c in section.items" :key="c.key">
                        <div class="flex items-center rounded-xl hover:bg-gray-50 dark:hover:bg-slate-700/40 transition">
                            <button type="button" @click="choose(c)" class="flex-1 min-w-0 flex items-center gap-3 px-3 py-2 min-h-11 text-left" :aria-pressed="!!pendingFor(c)">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold truncate" :class="pendingFor(c) ? 'text-amber-700 dark:text-amber-400' : 'text-gray-800 dark:text-slate-100'" x-text="c.name"></span>
                                    <span class="block text-xs text-gray-500 dark:text-slate-400 truncate" x-show="c.brand || c.price"
                                          x-text="[c.brand, c.price ? money(c.price) : null].filter(Boolean).join(' · ')"></span>
                                </span>
                                <span x-show="!pendingFor(c)" class="material-icons-round -mr-1 text-gray-300 dark:text-slate-600">add_circle</span>
                            </button>
                            <button type="button" x-show="pendingFor(c)" @click="remove(pendingFor(c))" aria-label="{{ __('messages.delete') }}"
                                    class="shrink-0 w-10 h-10 flex items-center justify-center text-amber-500 hover:text-red-500 transition group/x">
                                {{-- Wrapped: the icon font's own display beats `hidden`. --}}
                                <span class="flex group-hover/x:hidden"><span class="material-icons-round">check_circle</span></span>
                                <span class="hidden group-hover/x:flex"><span class="material-icons-round">cancel</span></span>
                            </button>
                        </div>
                    </template>
                    <hr x-show="section.title" class="my-2 border-gray-100 dark:border-slate-700/60">
                    </div>
                    </template>
                    <p x-show="tab === 'recent' && !memory.recent.length" class="px-3 py-8 text-center text-sm text-gray-500 dark:text-slate-400">{{ __('messages.never_bought') }}</p>
                </div>
            </div>
        </aside>
    </div>

    {{-- ── Scan what is missing, all in one go ────────────────────────── --}}
    <div x-show="missing.length" x-cloak class="{{ $card }} mt-5 flex items-center pr-2 hover:border-amber-500 transition">
        <button type="button" @click="missingOpen = true" class="flex-1 min-w-0 p-4 pr-2 flex items-center gap-4 text-left">
            <span class="w-11 h-11 shrink-0 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <span class="material-icons-round">qr_code_scanner</span>
            </span>
            <span class="flex-1 min-w-0">
                <span class="block text-sm font-bold text-gray-900 dark:text-white" x-text="text.missing.replace(':count', missing.length)"></span>
                <span class="block text-xs text-gray-500 dark:text-slate-400">{{ __('messages.list_missing_hint') }}</span>
            </span>
            <span class="shrink-0 text-sm font-semibold text-amber-700 dark:text-amber-400">{{ __('messages.list_missing_start') }}</span>
        </button>
        <button type="button" @click="skipBarcodes(missing)" title="{{ __('messages.list_skip_all') }}" aria-label="{{ __('messages.list_skip_all') }}"
                class="shrink-0 w-11 h-11 rounded-xl text-gray-400 hover:text-red-500 flex items-center justify-center transition">
            <span class="material-icons-round text-xl">close</span>
        </button>
    </div>

    <div x-show="missingOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4" x-transition.opacity
         role="dialog" aria-modal="true" aria-label="{{ __('messages.barcode_scan') }}" @keydown.escape.window="missingOpen = false">
        <div class="absolute inset-0 bg-black/50" @click="missingOpen = false"></div>
        <div class="relative w-full max-w-md max-h-[85dvh] flex flex-col {{ $card }} max-sm:rounded-b-none">
            <div class="flex items-start justify-between p-5 pb-3">
                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white">{{ __('messages.barcode_scan') }}</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ __('messages.list_scan_this_hint') }}</p>
                </div>
                <button type="button" @click="missingOpen = false" aria-label="{{ __('messages.close') }}" class="shrink-0 w-10 h-10 -mt-2 -mr-2 text-gray-400 flex items-center justify-center">
                    <span class="material-icons-round">close</span>
                </button>
            </div>
            <div class="overflow-y-auto px-3 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                <p x-show="!missing.length" class="text-center py-10 text-sm text-gray-500 dark:text-slate-400"><span class="block text-4xl mb-2" aria-hidden="true">✅</span>{{ __('messages.list_missing_done') }}</p>
                <template x-for="item in missing" :key="item.id">
                    <div class="flex items-center rounded-xl hover:bg-gray-50 dark:hover:bg-slate-700/40 transition">
                        <button type="button" @click="hasCamera ? scan(item) : (missingOpen = false, edit(item))"
                                class="flex-1 min-w-0 min-h-11 flex items-center gap-3 px-2 text-left">
                            <span class="flex-1 min-w-0 truncate font-semibold text-sm text-gray-900 dark:text-white" x-text="item.name"></span>
                            <span class="material-icons-round text-amber-600 dark:text-amber-400">qr_code_scanner</span>
                        </button>
                        <button type="button" @click="skipBarcodes([item])" title="{{ __('messages.list_skip_one') }}" :aria-label="@js(__('messages.list_skip_one')) + ': ' + item.name"
                                class="shrink-0 w-11 h-11 text-gray-400 hover:text-red-500 flex items-center justify-center transition">
                            <span class="material-icons-round text-xl">close</span>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ── Everything else about one item ─────────────────────────────── --}}
    <div x-show="editing" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="editing = null"
         role="dialog" aria-modal="true" aria-label="{{ __('messages.list_details') }}">
        <div x-show="editing" x-transition.opacity class="absolute inset-0 bg-black/50" @click="editing = null"></div>
        <template x-if="editing">
            <form @submit.prevent="save()"
                  class="absolute bg-white dark:bg-slate-800 border-gray-100 dark:border-slate-700 shadow-2xl flex flex-col
                         inset-x-0 bottom-0 max-h-[92dvh] rounded-t-[28px] border-t
                         sm:inset-y-0 sm:left-auto sm:right-0 sm:w-[420px] sm:max-h-none sm:rounded-none sm:border-t-0 sm:border-l">
                <div class="flex items-center gap-4 p-5 pb-4">
                    <template x-if="editing.image">
                        <img :src="editing.image" alt="" @@error="editing.image = null" class="w-16 h-16 shrink-0 rounded-[20px] object-contain bg-white">
                    </template>
                    <input type="text" x-model="form.name" required maxlength="255" aria-label="{{ __('messages.product_name') }}"
                           class="flex-1 min-w-0 bg-transparent text-xl font-extrabold text-gray-900 dark:text-white border-0 border-b-2 border-transparent focus:border-amber-500 outline-none py-1">
                    <button type="button" @click="editing = null" aria-label="{{ __('messages.close') }}" class="shrink-0 w-10 h-10 -mr-2 text-gray-400 flex items-center justify-center">
                        <span class="material-icons-round">close</span>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-5 pb-5 space-y-5">
                    {{-- Barcode: either what it brought, or the way to bring it --}}
                    <div class="rounded-2xl border p-4" :class="editing.has_barcode ? 'border-emerald-500/40 bg-emerald-500/5' : 'border-dashed border-amber-500/60 bg-amber-500/5'">
                        <template x-if="editing.has_barcode">
                            <div>
                                <div class="flex items-center gap-1.5 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                    <span class="material-icons-round text-base">verified</span>{{ __('messages.list_remembered') }}
                                    <span class="ml-auto font-medium text-gray-500 dark:text-slate-400" x-text="editing.product.barcode"></span>
                                </div>
                                <div class="flex items-center gap-2 mt-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="editing.product.name"></p>
                                        <p class="text-xs text-gray-500 dark:text-slate-400" x-text="[editing.product.brand, editing.product.net_quantity].filter(Boolean).join(' · ')"></p>
                                    </div>
                                    <span x-show="grade(editing)" class="w-8 h-8 rounded-lg font-extrabold uppercase inline-flex items-center justify-center"
                                          :class="gradeClass(editing)" x-text="grade(editing)" title="{{ __('messages.nutri_score') }}"></span>
                                </div>
                                <div class="flex justify-between mt-3 text-xs font-semibold">
                                    <a :href="'/products/' + editing.product_id" class="py-1 text-amber-700 dark:text-amber-400 hover:underline">{{ __('messages.list_all_details') }}</a>
                                    <button type="button" @click="unlink(editing)" :disabled="linking" class="py-1 text-gray-500 dark:text-slate-400 hover:text-red-500">{{ __('messages.list_forget_barcode') }}</button>
                                </div>
                            </div>
                        </template>
                        <template x-if="!editing.has_barcode">
                            <div>
                                <button type="button" x-show="hasCamera" @click="scan(editing)" :disabled="linking"
                                        class="w-full h-11 mb-2.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-800 dark:text-amber-300 text-sm font-bold flex items-center justify-center gap-2 transition">
                                    <span class="material-icons-round" :class="linking && 'animate-spin'" x-text="linking ? 'refresh' : 'qr_code_scanner'"></span>{{ __('messages.list_scan_this') }}
                                </button>
                                <div class="flex gap-2">
                                    <input type="text" inputmode="numeric" x-model="manualBarcode" @keydown.enter.prevent="link(editing, manualBarcode)" maxlength="20"
                                           placeholder="{{ __('messages.list_or_type_barcode') }}" aria-label="{{ __('messages.barcode') }}" class="{{ $input }}">
                                    <button type="button" x-show="manualBarcode" @click="link(editing, manualBarcode)" :disabled="linking" aria-label="{{ __('messages.save') }}"
                                            class="shrink-0 w-11 rounded-xl bg-amber-500 text-slate-900 flex items-center justify-center"><span class="material-icons-round">check</span></button>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-2">{{ __('messages.list_scan_this_hint') }}</p>
                                <a x-show="editing.product_id" :href="'/products/' + editing.product_id + '/edit'" class="inline-block mt-2 text-xs font-semibold text-amber-700 dark:text-amber-400 hover:underline">{{ __('messages.list_all_details') }}</a>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="item-quantity" class="{{ $label }}">{{ __('messages.quantity') }}</label>
                            <input id="item-quantity" type="number" inputmode="decimal" step="any" min="0.1" max="9999" required x-model="form.quantity" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="item-unit" class="{{ $label }}">{{ __('messages.unit') }}</label>
                            <select id="item-unit" x-model="form.unit" class="{{ $input }}">
                                @foreach(\App\Support\Units::options() as $key => $unit)
                                    <option value="{{ $key }}">{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="item-price" class="{{ $label }}">{{ __('messages.list_price_each') }}</label>
                            <input id="item-price" type="number" inputmode="decimal" step="0.01" min="0" max="99999" x-model="form.price" class="{{ $input }}">
                        </div>
                        <div>
                            <span class="{{ $label }}">{{ __('messages.list_total') }}</span>
                            <p class="py-2 text-lg font-extrabold text-gray-900 dark:text-white" x-text="form.price === '' ? '–' : money(form.price * form.quantity)"></p>
                        </div>
                    </div>

                    <fieldset>
                        <legend class="{{ $label }}">{{ __('messages.list_aisle') }}</legend>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="a in aisles" :key="a.key">
                                <button type="button" @click="form.aisle = a.key" :aria-pressed="form.aisle === a.key"
                                        class="h-9 px-2.5 rounded-full border text-xs font-medium inline-flex items-center gap-1.5 transition"
                                        :class="form.aisle === a.key ? 'bg-amber-500 border-amber-500 text-slate-900' : 'border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:border-amber-500'">
                                    <span x-text="a.emoji" aria-hidden="true"></span><span x-text="a.label"></span>
                                </button>
                            </template>
                        </div>
                    </fieldset>

                    <div>
                        <label for="item-note" class="{{ $label }}">{{ __('messages.note') }}</label>
                        <input id="item-note" type="text" x-model="form.note" maxlength="500" placeholder="{{ __('messages.list_note_ph') }}" class="{{ $input }}">
                    </div>
                </div>

                <div class="flex gap-3 p-4 border-t border-gray-100 dark:border-slate-700 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                    <button type="button" @click="remove(editing)" aria-label="{{ __('messages.delete') }}"
                            class="w-12 h-12 shrink-0 rounded-xl bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-500/20 flex items-center justify-center transition">
                        <span class="material-icons-round">delete</span>
                    </button>
                    <button type="submit" :disabled="saving"
                            class="flex-1 h-12 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 font-bold transition">{{ __('messages.save') }}</button>
                </div>
            </form>
        </template>
    </div>

    <x-barcode-scanner :button="false" />

    <div x-show="toast" x-cloak x-transition role="status"
         class="fixed bottom-[calc(7rem+env(safe-area-inset-bottom))] lg:bottom-8 left-1/2 -translate-x-1/2 z-[70] w-max max-w-[90vw] px-5 py-3 rounded-2xl shadow-xl text-white text-sm font-medium flex items-center gap-4"
         :class="toast?.isError ? 'bg-red-600' : 'bg-gray-900 dark:bg-slate-600'">
        <span class="flex-1 text-center" x-text="toast?.msg"></span>
        <button type="button" x-show="!!toast?.undo" @click="toast.undo()" class="shrink-0 -my-2 py-2 font-bold text-amber-400">{{ __('messages.undo') }}</button>
    </div>
</div>
@endsection
