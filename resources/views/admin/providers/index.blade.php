@extends('layouts.app')
@section('title', __('messages.providers'))
@section('content')
    <div class="max-w-[960px] mx-auto">
        <x-back-header :href="route('settings')" :title="__('messages.providers')">
            <x-slot:actions><x-btn :href="route('admin.providers.create', array_filter(['category_id' => request('category_id')]))" icon="add"><span class="max-sm:sr-only">{{ __('messages.add') }}</span></x-btn></x-slot:actions>
        </x-back-header>
        <form method="GET" action="{{ route('admin.providers.index') }}" class="mb-3">
            <x-rows><x-row :label="__('messages.category')"><x-pick name="category_id" onchange="this.form.submit()"><option value="">{{ __('messages.all') }}</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(request('category_id') === $cat->id)>{{ $cat->name }}</option>@endforeach</x-pick></x-row></x-rows>
        </form>
        @if($providers->isEmpty())
            <x-card class="!rounded-[30px]"><x-empty-state quiet icon="storefront" :title="__('messages.nothing_here_yet')" /></x-card>
        @else
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($providers as $provider)
                    <a href="{{ route('admin.providers.edit', $provider) }}" class="min-w-0 min-h-[66px] rounded-3xl bg-white dark:bg-slate-800 px-3 py-2.5 pr-4 flex items-center gap-3">
                        <span class="w-[42px] h-[42px] rounded-full overflow-hidden bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 shrink-0 flex items-center justify-center font-medium">@if($provider->logo_url)<img src="{{ $provider->logo_url }}" alt="" loading="lazy" class="w-full h-full object-contain bg-white p-1">@else{{ mb_strtoupper(mb_substr($provider->name, 0, 1)) }}@endif</span>
                        <span class="flex-1 min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white truncate">{{ $provider->name }}</span><span class="block text-sm text-gray-500 dark:text-slate-400 truncate">{{ $provider->categories->pluck('name')->join(', ') }}</span></span>
                        <span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">chevron_right</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-5">{{ $providers->links() }}</div>
        @endif
    </div>
@endsection
