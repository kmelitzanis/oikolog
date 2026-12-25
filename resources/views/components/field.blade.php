{{--
    Label chrome for one form control — label, required star / "(optional)" hint,
    validation error and help text. The control itself goes in the slot.

    &lt;x-field :label="__('messages.bill_name')" name="name" required>
        &lt;x-input name="name" :value="old('name')" />
    &lt;/x-field>
--}}
@props([
    'label'    => null,
    'name'     => null,
    'required' => false,
    'optional' => false,
    'hint'     => null,
])
<div {{ $attributes->class(['min-w-0']) }}>
    @if($label)
        <label @if($name) for="{{ $name }}" @endif
               class="block text-sm text-gray-500 dark:text-slate-400 mb-1.5 ml-1">
            {{ $label }}
            @if($required)<span class="text-amber-700 dark:text-amber-400">*</span>@endif
            @if($optional)<span class="">({{ __('messages.optional') }})</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if($hint)
        <p class="mt-1.5 ml-1 text-sm text-gray-500 dark:text-slate-400">{{ $hint }}</p>
    @endif

    @if($name)
        @error($name)
            <p class="mt-1.5 ml-1 text-sm text-red-700 dark:text-red-300 flex items-center gap-1">
                {{ $message }}
            </p>
        @enderror
    @endif
</div>
