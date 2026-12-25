@extends('layouts.app')
@section('title', __('messages.two_factor_short'))
@section('content')
    @php $code = 'min-h-16 !text-[1.75rem] text-center tracking-[0.18em] tabular-nums'; @endphp
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="route('settings')" :title="__('messages.two_factor_short')" />
        <x-card class="!rounded-[30px] space-y-5">
            <div>
                <h2 class="text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white">{{ $enabled ? __('messages.two_factor_is_enabled') : __('messages.two_factor_is_disabled') }}</h2>
                <p class="mt-1 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ $enabled ? __('messages.two_factor_disable_hint') : __('messages.two_factor_setup_hint') }}</p>
            </div>
            @if($enabled)
                <form method="POST" action="{{ route('2fa.disable') }}" class="space-y-3">
                    @csrf
                    <x-field :label="__('messages.authentication_code')" name="code"><x-input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" placeholder="000 000" required :class="$code" /></x-field>
                    <x-btn variant="danger" size="lg" block>{{ __('messages.two_factor_disable') }}</x-btn>
                </form>
            @else
                {{-- Rendered by bacon-qr-code from our own otpauth URL. --}}
                <div class="flex justify-center"><div class="p-4 bg-white rounded-[22px] in-[.dark]:block">{!! $qrCodeSvg !!}</div></div>
                <div class="rounded-[22px] bg-gray-100 dark:bg-slate-700 p-4 text-center"><p class="text-sm text-gray-500 dark:text-slate-300 mb-1">{{ __('messages.manual_entry_key') }}</p><p class="font-mono text-base font-medium text-gray-900 dark:text-white tracking-widest break-all select-all">{{ $secret }}</p></div>
                <form method="POST" action="{{ route('2fa.enable') }}" class="space-y-3">
                    @csrf
                    <x-field :label="__('messages.two_factor_confirm_code')" name="code"><x-input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" placeholder="000 000" required :class="$code" /></x-field>
                    <x-btn size="lg" block>{{ __('messages.two_factor_enable') }}</x-btn>
                </form>
            @endif
        </x-card>
    </div>
@endsection
