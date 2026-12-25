@extends('layouts.app')
@section('title', __('messages.translations'))

@section('content')
    <div class="max-w-[960px] mx-auto">
        <x-back-header :href="route('settings')" :title="__('messages.translations')">
            <x-slot:actions><x-btn :href="route('translations.create')" icon="add"><span class="max-sm:sr-only">{{ __('messages.add') }}</span></x-btn></x-slot:actions>
        </x-back-header>
        <p class="ml-1 mb-3 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.translations_hint') }}</p>
        @if($translations->isEmpty())
            <x-card class="!rounded-[30px]"><x-empty-state quiet icon="translate" :text="__('messages.no_translations')" /></x-card>
        @else
            <div class="rounded-[30px] bg-white dark:bg-slate-800 px-5 divide-y divide-gray-100 dark:divide-slate-700">
                @foreach($translations as $t)
                    <a href="{{ route('translations.edit', $t) }}" class="flex items-center gap-3 min-h-16 py-3">
                        <span class="w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 shrink-0 flex items-center justify-center text-sm font-medium uppercase text-gray-900 dark:text-white">{{ $t->locale }}</span>
                        <span class="flex-1 min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white break-words">{{ \Illuminate\Support\Str::limit($t->value, 160) }}</span><span class="block text-sm text-gray-500 dark:text-slate-400 break-all">{{ $t->group }}.{{ $t->key }}</span></span>
                        <span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">chevron_right</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-5">{{ $translations->links() }}</div>
        @endif
    </div>
@endsection
