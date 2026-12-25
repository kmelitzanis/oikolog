@extends('layouts.app')
@section('title', __('messages.categories'))
@section('content')
    <div class="max-w-[960px] mx-auto">
        <x-back-header :href="route('settings')" :title="__('messages.categories')">
            <x-slot:actions><x-btn :href="route('admin.categories.create')" icon="add"><span class="max-sm:sr-only">{{ __('messages.add') }}</span></x-btn></x-slot:actions>
        </x-back-header>
        @if($categories->isEmpty())
            <x-card class="!rounded-[30px]"><x-empty-state quiet icon="category" :title="__('messages.nothing_here_yet')" /></x-card>
        @else
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($categories as $cat)
                    <a href="{{ route('admin.categories.edit', $cat) }}" class="min-w-0 min-h-[66px] rounded-3xl bg-white dark:bg-slate-800 px-3 py-2.5 pr-4 flex items-center gap-3">
                        <span class="w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 shrink-0 flex items-center justify-center"><span class="material-icons-round text-[20px]" aria-hidden="true">{{ $cat->icon }}</span></span>
                        <span class="flex-1 min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white truncate">{{ $cat->name }}</span>@unless($cat->is_system)<span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.category_private') }}</span>@endunless</span>
                        <span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">chevron_right</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-5">{{ $categories->links() }}</div>
        @endif
    </div>
@endsection
