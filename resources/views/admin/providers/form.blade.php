@extends('layouts.app')
@php
    $editing = isset($provider);
    $title = $editing ? $provider->name : __('messages.new_provider');
    $checked = (array) old('category_ids', $editing ? $selectedCategoryIds : array_filter([$selectedCatId ?? null]));
    $value = fn(string $key) => old($key, $editing ? $provider->$key : '');
    $patterns = ['email_from_pattern', 'email_subject_pattern', 'email_amount_pattern'];
@endphp
@section('title', $title)
@section('content')
    <div class="max-w-[560px] mx-auto">
        <x-back-header :href="route('admin.providers.index', array_filter(['category_id' => $selectedCatId ?? null]))" :title="$title">
            @if($editing)
                <x-slot:actions><form method="POST" action="{{ route('admin.providers.destroy', $provider) }}" data-confirm="{{ __('messages.confirm_delete_named', ['name' => $provider->name]) }}" data-confirm-ok="{{ __('messages.delete') }}">@csrf @method('DELETE')<x-icon-btn tone="danger" icon="delete" title="{{ __('messages.delete') }}" aria-label="{{ __('messages.delete') }}" /></form></x-slot:actions>
            @endif
        </x-back-header>

        <form method="POST" action="{{ $editing ? route('admin.providers.update', $provider) : route('admin.providers.store') }}" enctype="multipart/form-data" class="space-y-3.5">
            @csrf
            @if($editing) @method('PUT') @endif

            <label class="flex items-center gap-4 rounded-3xl bg-white dark:bg-slate-800 p-3 cursor-pointer focus-within:ring-2 focus-within:ring-amber-500" x-data="{ src: @js($editing ? $provider->logo_url : null) }">
                <span class="w-14 h-14 rounded-full overflow-hidden bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 shrink-0 flex items-center justify-center"><img x-show="src" x-cloak :src="src" alt="" class="w-full h-full object-contain bg-white p-1.5"><span x-show="! src" class="material-icons-round" aria-hidden="true">add_photo_alternate</span></span>
                <span class="min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white">{{ __('messages.logo') }}</span><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.pick_image') }}</span></span>
                <input type="file" name="logo" accept="image/*" class="sr-only" @change="if ($el.files[0]) src = URL.createObjectURL($el.files[0])">
            </label>
            @error('logo')<p class="ml-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror

            <x-rows>
                <x-row :label="__('messages.name')" name="name"><x-pick as="input" name="name" required maxlength="100" value="{{ $value('name') }}" /></x-row>
                <x-row :label="__('messages.website')" name="website"><x-pick as="input" type="url" name="website" maxlength="255" placeholder="https://example.com" value="{{ $value('website') }}" /></x-row>
                <x-row :label="__('messages.phone')" name="phone"><x-pick as="input" type="tel" name="phone" maxlength="30" value="{{ $value('phone') }}" /></x-row>
                <x-row :label="__('messages.notes')" name="notes"><x-pick as="input" name="notes" maxlength="5000" placeholder="{{ __('messages.optional') }}" value="{{ $value('notes') }}" /></x-row>
            </x-rows>

            <fieldset>
                <legend class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.categories') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach($categories as $cat)
                        <label class="cursor-pointer"><input type="checkbox" name="category_ids[]" value="{{ $cat->id }}" class="peer sr-only" @checked(in_array($cat->id, $checked))>
                            <span class="min-h-11 px-4 rounded-full bg-white dark:bg-slate-800 text-gray-900 dark:text-white text-[0.9375rem] font-medium flex items-center gap-2 transition peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500"><span class="material-icons-round text-lg" aria-hidden="true">{{ $cat->icon }}</span>{{ $cat->name }}</span></label>
                    @endforeach
                </div>
                @error('category_ids')<p class="mt-2 ml-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror
            </fieldset>

            {{-- Invoice-mail crawling. Optional per provider: left blank, the
                 crawler simply skips this one. --}}
            <details class="group rounded-3xl bg-white dark:bg-slate-800" @if($errors->hasAny($patterns)) open @endif>
                <summary class="flex items-center gap-3 min-h-14 px-[18px] cursor-pointer list-none [&::-webkit-details-marker]:hidden text-[0.9375rem] font-medium text-gray-900 dark:text-white"><span class="flex-1">{{ __('messages.invoice_mail') }}</span><span class="material-icons-round text-gray-500 dark:text-slate-400 transition group-open:rotate-180" aria-hidden="true">expand_more</span></summary>
                <div class="px-[18px] pb-5 space-y-4">
                    <p class="text-sm text-gray-500 dark:text-slate-400">{{ __('messages.invoice_mail_hint') }}</p>
                    @foreach(['email_from_pattern' => ['sender_pattern', '@dei\.gr$', null], 'email_subject_pattern' => ['subject_pattern', 'λογαριασμ', null], 'email_amount_pattern' => ['amount_pattern', 'πληρωμ\S*\s*:?\s*([\d.,]+)\s*€', 'amount_pattern_hint']] as $key => [$label, $example, $hint])
                        <x-field :label="__('messages.' . $label)" :name="$key" :hint="$hint ? __('messages.' . $hint) : null"><x-input :name="$key" :id="$key" class="font-mono" :invalid="$errors->has($key)" :placeholder="$example" :value="$value($key)" autocapitalize="off" spellcheck="false" /></x-field>
                    @endforeach
                </div>
            </details>
            <x-save-bar />
        </form>
    </div>
@endsection
