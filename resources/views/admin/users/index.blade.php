@extends('layouts.app')
@section('title', __('messages.users'))
@section('content')
    <div class="max-w-[720px] mx-auto">
        <x-back-header :href="route('settings')" :title="__('messages.users')">
            <x-slot:actions><x-btn :href="route('admin.users.create')" icon="add"><span class="max-sm:sr-only">{{ __('messages.add') }}</span></x-btn></x-slot:actions>
        </x-back-header>
        <div class="space-y-2">
            @foreach($users as $user)
                <a href="{{ route('admin.users.edit', $user) }}" class="min-h-[66px] rounded-3xl bg-white dark:bg-slate-800 px-3 py-2.5 pr-4 flex items-center gap-3">
                    @include('partials.avatar', ['user' => $user, 'rounded' => 'rounded-full', 'size' => 'w-[42px] h-[42px]'])
                    <span class="flex-1 min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white truncate">{{ $user->name }}@if($user->is(auth()->user())) <span class="font-normal text-gray-500 dark:text-slate-400">({{ __('messages.you') }})</span>@endif</span><span class="block text-sm text-gray-500 dark:text-slate-400 truncate">{{ $user->is_admin ? __('messages.administrator') . ' · ' : '' }}{{ $user->email }}</span></span>
                    <span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">chevron_right</span>
                </a>
            @endforeach
        </div>
        <div class="mt-5">{{ $users->links() }}</div>
    </div>
@endsection
