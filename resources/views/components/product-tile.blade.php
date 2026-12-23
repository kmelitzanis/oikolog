{{-- The picture of a thing: its photo when a barcode brought one, else an emoji.
    A photo that no longer loads gives way to the emoji too. --}}
@props(['of', 'size' => 'w-11 h-11 rounded-2xl text-[1.35rem]'])
<span class="{{ $size }} shrink-0 overflow-hidden flex items-center justify-center bg-gray-50 dark:bg-slate-900/60" aria-hidden="true">
    <template x-if="{{ $of }}.image">
        <img :src="{{ $of }}.image" alt="" loading="lazy" @@error="{{ $of }}.image = null" class="w-full h-full object-contain bg-white">
    </template>
    <template x-if="!{{ $of }}.image"><span x-text="{{ $of }}.emoji"></span></template>
</span>
