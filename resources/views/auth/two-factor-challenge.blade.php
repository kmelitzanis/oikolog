@extends('layouts.guest')
@section('title', __('messages.two_factor_auth'))
@section('content')
    <h1 class="text-[2rem] leading-[1.1] tracking-[-0.045em] text-gray-900 dark:text-white">{{ __('messages.two_factor_auth') }}</h1>
    <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 mt-2 mb-6">{{ __('messages.two_factor_enter_code') }}</p>

    @if($errors->any())<div role="alert" class="rounded-[22px] bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 px-4 py-3 text-[0.9375rem] mb-4">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('2fa.verify') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf
        <x-input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" placeholder="000 000" required autofocus aria-label="{{ __('messages.authentication_code') }}" class="min-h-16 !text-[1.75rem] text-center tracking-[0.18em] tabular-nums" />
        <button type="submit" :disabled="submitting" class="w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 text-[1.0625rem] font-semibold transition">{{ __('messages.verify') }}</button>
        <a href="{{ route('login') }}" class="flex items-center justify-center min-h-11 text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.back_to_login') }}</a>
    </form>
@endsection
