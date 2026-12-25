{{-- The buttons of a small form: a full-width save in a sheet, save and cancel
     when it opens inside a list (`cancel` is the Alpine expression). --}}
@props(['cancel' => null])
@if($cancel)
    <div {{ $attributes->class('flex gap-2') }}><x-btn type="submit" class="flex-1 sm:flex-none">{{ __('messages.save') }}</x-btn><x-btn type="button" variant="ghost" class="flex-1 sm:flex-none" x-on:click="{{ $cancel }}">{{ __('messages.cancel') }}</x-btn></div>
@else
    <div {{ $attributes }}><x-save-bar /></div>
@endif
