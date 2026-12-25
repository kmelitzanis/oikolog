@extends('layouts.app')
@section('title', __('messages.products'))

{{--
    The product library. Nobody fills this in by hand as a chore: it is what
    has been scanned or entered from the shopping lists, so the page is built
    for finding something again rather than for data entry.
--}}

@section('content')
    @php
        $keep = fn(array $with) => route('products.index', array_filter($with + ['search' => request('search'), 'sort' => request('sort'), 'grade' => request('grade')]));
        $chip = fn(bool $on) => 'shrink-0 inline-flex items-center min-h-11 px-4 rounded-full text-[0.9375rem] font-medium whitespace-nowrap '
            . ($on ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white dark:bg-slate-800 text-gray-900 dark:text-white');
    @endphp

    <x-back-header :href="route('shopping-list.index')" :title="__('messages.products_short')" :subtitle="__('messages.products_summary', ['total' => $stats['total'], 'scored' => $stats['scored']])">
        <x-slot:actions><x-btn :href="route('products.create')" icon="add"><span class="max-sm:sr-only">{{ __('messages.add') }}</span></x-btn></x-slot:actions>
    </x-back-header>

    <form method="GET" action="{{ route('products.index') }}" role="search" class="mb-3">
        @foreach(['sort', 'grade'] as $k)@if(request($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
        <label class="flex items-center gap-2.5 h-14 px-5 rounded-full bg-white dark:bg-slate-800 focus-within:ring-2 focus-within:ring-amber-500"><span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">search</span><input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('messages.search_products') }}" aria-label="{{ __('messages.search_products') }}" class="flex-1 min-w-0 bg-transparent border-0 outline-none text-base text-gray-900 dark:text-white"></label>
    </form>

    <div class="flex gap-2 mb-4 overflow-x-auto no-scrollbar max-lg:-mx-4 max-lg:px-4 lg:flex-wrap">
        @foreach(['' => 'sort_by_name', 'bought' => 'sort_by_bought', 'recent' => 'sort_by_recent'] as $sort => $key)
            <a href="{{ $keep(['sort' => $sort ?: false]) }}" class="{{ $chip((string) request('sort') === $sort) }}" @if((string) request('sort') === $sort) aria-current="true" @endif>{{ __('messages.' . $key) }}</a>
        @endforeach
        {{-- Grade filter, using the badge itself as the control. A second tap clears it. --}}
        @foreach($stats['grades'] as $g => $count)
            @if($count > 0)<a href="{{ $keep(['grade' => request('grade') === $g ? false : $g]) }}" class="{{ $chip(request('grade') === $g) }} gap-2 !pl-1.5" @if(request('grade') === $g) aria-current="true" @endif><x-nutri-score :grade="$g" size="md" /><span class="tabular-nums">{{ $count }}</span></a>@endif
        @endforeach
    </div>

    @if($products->isEmpty())
        <x-card class="!rounded-[30px]"><x-empty-state icon="shopping_basket" :title="request('search') ? __('messages.nothing_found') : __('messages.no_products')" :text="request('search') ? null : __('messages.no_products_hint')" /></x-card>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach($products as $product)
                <a href="{{ route('products.show', $product) }}" class="min-w-0 min-h-[72px] rounded-[26px] bg-white dark:bg-slate-800 p-3 pr-4 flex gap-3 items-center">
                    <span class="w-12 h-12 rounded-full overflow-hidden bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 shrink-0 flex items-center justify-center">@if($product->imageUrl())<img src="{{ $product->imageUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover">@else<span class="material-icons-round text-[20px]" aria-hidden="true">shopping_basket</span>@endif</span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-base font-medium text-gray-900 dark:text-white truncate">{{ $product->name }}</span>
                        <span class="block text-sm text-gray-500 dark:text-slate-400 truncate">{{ collect([$product->brand ?: $product->category, $product->purchases_count ? ($product->purchases_count === 1 ? __('messages.bought_once') : __('messages.bought_times', ['count' => $product->purchases_count])) : null, $product->purchases_count && $product->last_purchased_at ? \Carbon\Carbon::parse($product->last_purchased_at)->diffForHumans() : null])->filter()->join(' · ') ?: __('messages.never_bought') }}</span>
                    </span>
                    @if($product->grade())<x-nutri-score :grade="$product->grade()" size="md" class="shrink-0" />@endif
                </a>
            @endforeach
        </div>
        @if($products->hasPages())<div class="mt-5">{{ $products->links() }}</div>@endif
    @endif
@endsection
