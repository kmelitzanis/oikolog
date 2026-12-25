@extends('layouts.guest')
@section('title', __('messages.sign_in'))
@section('content')
    <h1 class="text-[2rem] leading-[1.1] tracking-[-0.045em] text-gray-900 dark:text-white mb-6">{{ __('messages.sign_in_title') }}</h1>

    @if($errors->any())<div role="alert" class="rounded-[22px] bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 px-4 py-3 text-[0.9375rem] mb-4">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf
        <div><label for="email" class="block text-sm text-gray-500 dark:text-slate-400 mb-1.5 ml-1">{{ __('messages.email') }}</label>
            <x-input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="min-h-14" /></div>
        <div x-data="{ show: false }"><label for="password" class="block text-sm text-gray-500 dark:text-slate-400 mb-1.5 ml-1">{{ __('messages.password') }}</label>
            <div class="relative"><x-input type="password" x-bind:type="show ? 'text' : 'password'" id="password" name="password" required autocomplete="current-password" class="min-h-14 !pr-14" />
                <button type="button" @click="show = ! show" :aria-pressed="show" aria-label="{{ __('messages.show_password') }}" class="absolute right-1.5 top-1.5 w-11 h-11 rounded-full flex items-center justify-center text-gray-500 dark:text-slate-400"><span class="material-icons-round" aria-hidden="true" x-text="show ? 'visibility_off' : 'visibility'">visibility</span></button></div></div>
        <label class="flex items-center justify-between gap-3 min-h-11 px-1 cursor-pointer text-base text-gray-900 dark:text-white">{{ __('messages.remember_me') }}<input type="checkbox" name="remember" value="1" class="switch" @checked(old('remember'))></label>
        <button type="submit" :disabled="submitting" class="w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 text-[1.0625rem] font-semibold transition">{{ __('messages.sign_in') }}</button>
    </form>
@endsection
