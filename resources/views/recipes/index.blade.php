@extends('layouts.app')
@section('title', __('messages.recipes'))

@section('content')
    <x-page-header :title="__('messages.recipes')" :subtitle="$recipes->total() ? trans_choice('messages.recipe_count', $recipes->total(), ['count' => $recipes->total()]) : null">
        <x-slot:actions>
            <form method="GET" role="search" class="flex-1 sm:w-64">
                <label class="flex items-center gap-2 h-11 px-4 rounded-full bg-white dark:bg-slate-800 focus-within:ring-2 focus-within:ring-amber-500"><span class="material-icons-round text-xl text-gray-500 dark:text-slate-400" aria-hidden="true">search</span><input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('messages.search') }}" aria-label="{{ __('messages.search') }}" class="flex-1 min-w-0 bg-transparent border-0 outline-none text-base sm:text-[0.9375rem] text-gray-900 dark:text-white"></label>
            </form>
            <x-btn :href="route('recipes.create')" icon="add" class="whitespace-nowrap"><span class="max-sm:sr-only">{{ __('messages.add') }}</span></x-btn>
        </x-slot:actions>
    </x-page-header>

    @if($recipes->isEmpty())
        <x-card class="!rounded-[30px]"><x-empty-state icon="restaurant_menu" :title="request('search') ? __('messages.nothing_found') : __('messages.no_recipes')" :text="request('search') ? null : __('messages.no_recipes_hint')"><x-btn :href="route('recipes.create')" icon="add">{{ __('messages.create_recipe') }}</x-btn></x-empty-state></x-card>
    @else
        <div x-data="recipesIndex()" class="grid gap-3 grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($recipes as $r)
                @php $total = $r->totalMinutes(); @endphp
                <div class="relative min-w-0 rounded-[26px] lg:rounded-[30px] bg-white dark:bg-slate-800 p-2">
                    <a href="{{ route('recipes.show', $r) }}" class="block">
                        <div class="aspect-[4/3] rounded-[20px] lg:rounded-[24px] overflow-hidden bg-gray-100 dark:bg-slate-700 flex items-center justify-center text-gray-400 dark:text-slate-500">
                            @if($r->imageUrl())<img src="{{ $r->imageUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover">@else<span class="material-icons-round !text-[44px]" aria-hidden="true">restaurant_menu</span>@endif
                        </div>
                        <div class="px-2 lg:px-3 pt-2.5 pb-2 lg:pb-3">
                            <h2 class="text-base lg:text-[1.0625rem] leading-snug font-medium tracking-[-0.015em] text-gray-900 dark:text-white line-clamp-2">{{ $r->name }}</h2>
                            <p class="mt-0.5 text-sm text-gray-500 dark:text-slate-400">{{ collect([$total ? $total . ' ' . __('messages.min_short') : null, trans_choice('messages.serving_count', $r->servings, ['count' => $r->servings])])->filter()->join(' · ') }}</p>
                        </div>
                    </a>
                    <button type="button" data-fav="{{ $r->is_favorite ? '1' : '0' }}" @click="toggleFavorite('{{ $r->id }}', $el)" aria-label="{{ __('messages.favourite') }}: {{ $r->name }}"
                            class="absolute top-3 right-3 w-11 h-11 rounded-full bg-white/90 dark:bg-slate-900/80 flex items-center justify-center text-gray-900 dark:text-white [&[data-fav='1']]:bg-amber-500 [&[data-fav='1']]:text-slate-900 [&[data-fav='0']_.on]:!hidden [&[data-fav='1']_.off]:!hidden">
                        <span class="on material-icons-round text-xl" aria-hidden="true">favorite</span><span class="off material-icons-round text-xl" aria-hidden="true">favorite_border</span></button>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $recipes->links() }}</div>
    @endif
@endsection
